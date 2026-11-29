// Tiny in-process MQTT broker for tests: `node broker.mjs` prints "READY <port>".
import { Aedes } from 'aedes'
import { createServer } from 'node:net'

const aedes = await Aedes.createBroker()
const server = createServer(aedes.handle)
server.listen(Number(process.argv[2] ?? 0), '127.0.0.1', () => {
  console.log(`READY ${server.address().port}`)
})
process.on('SIGTERM', () => process.exit(0))
