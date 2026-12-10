'use strict';

const http = require('http');
const express = require('express');
const { Server } = require('socket.io');
const { verifySocketAuth, verifyServerSecret } = require('./auth');

const PORT = process.env.PORT || 3001;
const SECRET = process.env.ERP_REALTIME_SECRET || '';
const ORIGINS = (process.env.ERP_ALLOWED_ORIGINS || 'http://localhost:8000').split(',');

if (!SECRET) {
  console.error('ERP_REALTIME_SECRET is required. Refusing to start without it.');
  process.exit(1);
}

const app = express();
app.use(express.json({ limit: '100kb' }));

const server = http.createServer(app);
const io = new Server(server, { cors: { origin: ORIGINS } });

// Browsers: must present the HMAC token Laravel issued; each is placed in its company's room only.
io.use((socket, next) => {
  if (!verifySocketAuth(SECRET, socket.handshake.auth)) return next(new Error('unauthorized'));
  socket.data.companyId = String(socket.handshake.auth.company_id);
  next();
});

io.on('connection', (socket) => {
  socket.join(`company:${socket.data.companyId}`);
});

// Laravel -> Node. Only Laravel (holding the shared secret) may publish events.
app.post('/events', (req, res) => {
  if (!verifyServerSecret(SECRET, req.get('X-ERP-Secret'))) return res.sendStatus(401);

  const { event, company_id: companyId, payload } = req.body || {};
  if (typeof event !== 'string' || !/^[a-z_]+\.[a-z_]+$/.test(event)) return res.status(422).json({ error: 'bad event' });

  if (companyId) io.to(`company:${companyId}`).emit(event, payload || {});
  else io.emit(event, payload || {});

  res.json({ ok: true });
});

app.get('/health', (_req, res) => res.json({ ok: true, clients: io.engine.clientsCount }));

if (require.main === module) {
  server.listen(PORT, () => console.log(`ERP realtime listening on :${PORT}`));
}

module.exports = { app, server, io };
