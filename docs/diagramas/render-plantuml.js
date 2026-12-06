#!/usr/bin/env node
/**
 * Renderiza un archivo .puml a PNG (o SVG) usando el servidor público de PlantUML.
 * Útil cuando no hay Java instalado localmente.
 *
 * Uso:
 *   node docs/diagramas/render-plantuml.js <archivo.puml> [png|svg]
 *
 * Variables de entorno opcionales:
 *   PLANTUML_SERVER  (por defecto https://www.plantuml.com/plantuml)
 *
 * Nota: el contenido del diagrama se envía al servidor indicado.
 */
const fs = require('fs');
const path = require('path');
const zlib = require('zlib');

const ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz-_';

/** Codificación base64 propia de PlantUML (alfabeto distinto al estándar). */
function encode64(buffer) {
  let out = '';
  for (let i = 0; i < buffer.length; i += 3) {
    const b1 = buffer[i];
    const b2 = i + 1 < buffer.length ? buffer[i + 1] : 0;
    const b3 = i + 2 < buffer.length ? buffer[i + 2] : 0;
    out += ALPHABET[b1 >> 2];
    out += ALPHABET[((b1 & 0x3) << 4) | (b2 >> 4)];
    out += ALPHABET[((b2 & 0xf) << 2) | (b3 >> 6)];
    out += ALPHABET[b3 & 0x3f];
  }
  return out;
}

async function main() {
  const input = process.argv[2];
  const format = (process.argv[3] || 'png').toLowerCase();
  if (!input || !['png', 'svg'].includes(format)) {
    console.error('Uso: node render-plantuml.js <archivo.puml> [png|svg]');
    process.exit(1);
  }

  const source = fs.readFileSync(input, 'utf8');
  const encoded = encode64(zlib.deflateRawSync(Buffer.from(source, 'utf8'), { level: 9 }));
  const server = (process.env.PLANTUML_SERVER || 'https://www.plantuml.com/plantuml').replace(/\/$/, '');
  const url = `${server}/${format}/${encoded}`;

  const res = await fetch(url);
  const body = Buffer.from(await res.arrayBuffer());
  const output = path.join(path.dirname(input), `${path.basename(input, path.extname(input))}.${format}`);
  fs.writeFileSync(output, body);

  // El servidor devuelve HTTP 400 junto con una imagen que describe el error de sintaxis.
  if (!res.ok) {
    console.error(`El servidor respondió HTTP ${res.status}. Revisa ${output} para ver el error de sintaxis.`);
    process.exit(2);
  }
  console.log(`Generado: ${output} (${body.length} bytes)`);
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
