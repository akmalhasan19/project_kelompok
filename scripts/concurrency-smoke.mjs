#!/usr/bin/env node

/**
 * Smoke test concurrency lewat HTTP.
 *
 * Login memakai email/password uji, lalu mengirim N request booking paralel ke
 * endpoint /bookings dan merangkum status yang diterima.
 *
 * Contoh:
 *   BASE_URL=http://127.0.0.1:8000 \
 *   SMOKE_EMAIL=user@example.test SMOKE_PASSWORD=password \
 *   RESOURCE_ID=1 SERVICE_DATE=2026-12-10 STARTS_AT=10:00 ENDS_AT=11:00 \
 *   PARTICIPANTS=5 node scripts/concurrency-smoke.mjs
 */

import http from 'node:http';
import { URL } from 'node:url';

const baseUrl = process.env.BASE_URL ?? 'http://127.0.0.1:8000';
const email = process.env.SMOKE_EMAIL;
const password = process.env.SMOKE_PASSWORD;
const count = Number(process.env.COUNT ?? 50);
const resourceType = process.env.RESOURCE_TYPE ?? 'interval';
const resourceId = Number(process.env.RESOURCE_ID);
const serviceDate = process.env.SERVICE_DATE;
const startsAt = process.env.STARTS_AT ?? '10:00';
const endsAt = process.env.ENDS_AT ?? '11:00';
const timeSlotId = process.env.TIME_SLOT_ID ? Number(process.env.TIME_SLOT_ID) : null;
const participants = Number(process.env.PARTICIPANTS ?? 5);

if (!email || !password || !resourceId || !serviceDate) {
  console.error('SMOKE_EMAIL, SMOKE_PASSWORD, RESOURCE_ID, dan SERVICE_DATE wajib diisi.');
  process.exit(1);
}

const cookies = new Map();

function storeCookies(headers) {
  const raw = headers['set-cookie'] ?? [];

  for (const cookie of raw) {
    const [pair] = cookie.split(';');
    const index = pair.indexOf('=');
    cookies.set(pair.slice(0, index), pair.slice(index + 1));
  }
}

function cookieHeader() {
  return [...cookies.entries()].map(([key, value]) => `${key}=${value}`).join('; ');
}

function xsrfHeader() {
  const token = cookies.get('XSRF-TOKEN');

  return token ? decodeURIComponent(token) : '';
}

function request(path, { method = 'GET', headers = {}, body = null } = {}) {
  return new Promise((resolve, reject) => {
    const url = new URL(path, baseUrl);

    const req = http.request(
      {
        hostname: url.hostname,
        port: url.port,
        path: `${url.pathname}${url.search}`,
        method,
        headers: { Connection: 'close', ...headers },
      },
      (res) => {
        let data = '';
        res.setEncoding('utf8');
        res.on('data', (chunk) => {
          data += chunk;
        });
        res.on('end', () => {
          storeCookies(res.headers);
          resolve({ status: res.statusCode ?? 0, headers: res.headers, body: data });
        });
      },
    );

    req.setTimeout(30000, () => req.destroy(new Error('Request timeout.')));
    req.on('error', reject);

    if (body !== null) {
      req.write(body);
    }

    req.end();
  });
}

async function login() {
  await request('/login', { headers: { Accept: 'text/html' } });

  const response = await request('/login', {
    method: 'POST',
    headers: {
      Accept: 'text/html',
      'Content-Type': 'application/x-www-form-urlencoded',
      Cookie: cookieHeader(),
      'X-XSRF-TOKEN': xsrfHeader(),
    },
    body: new URLSearchParams({ email, password, remember: '1' }).toString(),
  });

  if (response.status !== 302 && response.status !== 303) {
    throw new Error(`Login gagal dengan status ${response.status}.`);
  }
}

async function attempt(index) {
  const started = performance.now();
  const payload = {
    resource_type: resourceType,
    resource_id: resourceId,
    service_date: serviceDate,
    participant_count: participants,
    purpose: `Smoke concurrency #${index + 1}`,
  };

  if (resourceType === 'interval') {
    payload.starts_at = startsAt;
    payload.ends_at = endsAt;
  } else {
    payload.time_slot_id = timeSlotId;
  }

  try {
    const response = await request('/bookings', {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        Cookie: cookieHeader(),
        'X-XSRF-TOKEN': xsrfHeader(),
      },
      body: JSON.stringify(payload),
    });

    let decoded = {};

    try {
      decoded = JSON.parse(response.body);
    } catch {
      decoded = {};
    }

    return {
      status: response.status,
      code: decoded?.reservation?.code ?? null,
      message: decoded?.message ?? null,
      ms: Math.round(performance.now() - started),
    };
  } catch (error) {
    return {
      status: 0,
      code: null,
      message: String(error),
      ms: Math.round(performance.now() - started),
    };
  }
}

await login();

const startedAt = performance.now();
const results = await Promise.all(Array.from({ length: count }, (_, index) => attempt(index)));
const durationMs = Math.round(performance.now() - startedAt);

const summary = results.reduce((acc, result) => {
  acc[result.status] = (acc[result.status] ?? 0) + 1;
  return acc;
}, {});

const created = results.filter((result) => result.status === 201);
const conflicts = results.filter((result) => result.status === 409 || result.status === 422);
const throttled = results.filter((result) => result.status === 429);
const errors = results.filter((result) => result.status === 0 || result.status >= 500);

const latencies = results.map((result) => result.ms).sort((a, b) => a - b);
const percentile = (fraction) => {
  if (latencies.length === 0) {
    return 0;
  }

  const index = Math.min(latencies.length - 1, Math.ceil(fraction * latencies.length) - 1);
  return latencies[index];
};

const report = {
  requests: count,
  duration_ms: durationMs,
  status_counts: summary,
  created: created.length,
  created_codes: created.map((result) => result.code),
  conflicts: conflicts.length,
  throttled: throttled.length,
  errors: errors.length,
  error_rate_percent: Number(((errors.length / count) * 100).toFixed(2)),
  latency_ms: {
    p50: percentile(0.5),
    p95: percentile(0.95),
    max: latencies.at(-1) ?? 0,
  },
  samples: conflicts.slice(0, 3).map((result) => ({ status: result.status, message: result.message })),
};

console.log(JSON.stringify(report, null, 2));

if (process.env.REPORT_PATH) {
  const { writeFileSync } = await import('node:fs');
  writeFileSync(process.env.REPORT_PATH, `${JSON.stringify(report, null, 2)}\n`);
}

if (created.length !== 1 || errors.length !== 0) {
  process.exitCode = 2;
}
