'use strict';

const test = require('node:test');
const assert = require('node:assert');
const { expectedToken, verifySocketAuth, verifyServerSecret } = require('../src/auth');

test('accepts a token issued for the same company and user', () => {
  const token = expectedToken('s3cret', 1, 7);
  assert.ok(verifySocketAuth('s3cret', { company_id: 1, user_id: 7, token }));
});

test('rejects a token reused for another company', () => {
  const token = expectedToken('s3cret', 1, 7);
  assert.equal(verifySocketAuth('s3cret', { company_id: 2, user_id: 7, token }), false);
});

test('rejects missing fields and empty secret', () => {
  assert.equal(verifySocketAuth('s3cret', {}), false);
  assert.equal(verifySocketAuth('', { company_id: 1, user_id: 1, token: 'x' }), false);
});

test('server secret comparison', () => {
  assert.ok(verifyServerSecret('abc', 'abc'));
  assert.equal(verifyServerSecret('abc', 'abd'), false);
  assert.equal(verifyServerSecret('abc', undefined), false);
});
