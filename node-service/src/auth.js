'use strict';

const crypto = require('crypto');

/** HMAC the Laravel layout generates for each signed-in user: sha256(secret, "<company>:<user>"). */
function expectedToken(secret, companyId, userId) {
  return crypto.createHmac('sha256', secret).update(`${companyId}:${userId}`).digest('hex');
}

function safeEqual(a, b) {
  const x = Buffer.from(String(a));
  const y = Buffer.from(String(b));
  return x.length === y.length && crypto.timingSafeEqual(x, y);
}

function verifySocketAuth(secret, auth = {}) {
  if (!secret || !auth.company_id || !auth.user_id || !auth.token) return false;
  return safeEqual(auth.token, expectedToken(secret, auth.company_id, auth.user_id));
}

function verifyServerSecret(secret, header) {
  return Boolean(secret) && Boolean(header) && safeEqual(header, secret);
}

module.exports = { expectedToken, verifySocketAuth, verifyServerSecret };
