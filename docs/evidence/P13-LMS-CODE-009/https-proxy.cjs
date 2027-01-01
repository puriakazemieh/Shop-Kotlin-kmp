const {readFileSync} = require('node:fs');
const https = require('node:https');
const http = require('node:http');
const port = Number(readFileSync(process.argv[2], 'utf8'));
https.createServer({key:readFileSync('tls.key'), cert:readFileSync('tls.crt')}, (req,res) => {
  const upstream = http.request({hostname:'127.0.0.1',port,path:req.url,method:req.method,
    headers:{...req.headers, 'x-forwarded-proto':'https'}}, inner => {
    res.writeHead(inner.statusCode,inner.headers);
    inner.pipe(res);
  });
  upstream.on('error', () => {res.writeHead(502).end();});
  req.pipe(upstream);
}).listen(18443,'127.0.0.1');
