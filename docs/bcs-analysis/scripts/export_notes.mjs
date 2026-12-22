// Dumps the site's 52nd BCS target notes to JSON. Usage: node export_notes.mjs out.json
import fs from 'fs';import path from 'path';import {fileURLToPath,pathToFileURL} from 'url';import os from 'os';
const dir=path.resolve(path.dirname(fileURLToPath(import.meta.url)),'../../../frontend/src/content/target');
const tmp=fs.mkdtempSync(path.join(os.tmpdir(),'notes-'));const out={};
for(const f of fs.readdirSync(dir).filter(f=>f.endsWith('.js'))){const t=path.join(tmp,f.replace('.js','.mjs'));fs.copyFileSync(path.join(dir,f),t);try{out[f.replace('.js','')]=(await import(pathToFileURL(t))).default}catch(e){console.error(f,e.message)}}
fs.writeFileSync(process.argv[2],JSON.stringify(out));
const keys={},sk={};for(const n of Object.values(out)){for(const k in n)keys[k]=(keys[k]||0)+1;for(const s of n?.sections||[])for(const k in s)sk[k]=(sk[k]||0)+1}
console.log(Object.keys(out).length,JSON.stringify(keys),JSON.stringify(sk));
