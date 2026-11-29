// Tiny in-memory MQTT broker for the round-trip tests.
// `node broker.mjs [port]` prints "READY <port>"; port 0 (default) picks a free one.
import { Aedes } from 'aedes'
import { createServer } from 'node:net'

const aedes = await Aedes.createBroker()
const server = createServer(aedes.handle)
server.listen(Number(process.argv[2] ?? 0), '127.0.0.1', () => {
  console.log(`READY ${server.address().port}`)
})

// A test that forgets to stop us must not leave a broker behind.
setTimeout(() => process.exit(1), 120_000).unref()

process.on('SIGTERM', () => process.exit(0))
