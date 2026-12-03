import json, struct, zlib
from pathlib import Path
root=Path(__file__).resolve().parents[1]
m=json.loads((root/'portal.webmanifest').read_text())
assert m['display']=='standalone' and m['id']==m['start_url']=='/index.php'
assert {'192x192','512x512'} <= {i['sizes'] for i in m['icons']}
for n in [180,192,512]:
    b=(root/f'assets/branding/iworks-app-{n}.png').read_bytes()
    assert b[:8]==b'\x89PNG\r\n\x1a\n'
    pos=8; chunks={}
    while pos<len(b):
        size=struct.unpack('>I',b[pos:pos+4])[0];kind=b[pos+4:pos+8];value=b[pos+8:pos+8+size]
        assert zlib.crc32(kind+value)==struct.unpack('>I',b[pos+8+size:pos+12+size])[0]
        chunks.setdefault(kind,[]).append(value);pos+=size+12
    w,h,depth,kind,*_=struct.unpack('>IIBBBBB',chunks[b'IHDR'][0])
    assert (w,h,depth,kind)==(n,n,2,3)
    raw=zlib.decompress(b''.join(chunks[b'IDAT']))
    assert len(raw)==n*(1+n//4)
    assert chunks[b'PLTE'][0][:3]==bytes([255,255,255])
    assert chunks[b'PLTE'][0][-3:]==bytes([255,102,0])
    # At least 3% opaque orange; outer edge remains white for icon cropping.
    pixels=[p for y in range(n) for v in raw[y*(1+n//4)+1:(y+1)*(1+n//4)] for p in (v>>6,(v>>4)&3,(v>>2)&3,v&3)]
    assert sum(p==3 for p in pixels)>n*n*.03
    assert not any(pixels[:n]+pixels[-n:]+pixels[::n]+pixels[n-1::n])
    assert len(b)<80000
assert "addEventListener('fetch'" not in (root/'portal-sw.js').read_text()
assert 'caches.open' not in (root/'portal-sw.js').read_text()
print('PASS: installable manifest, valid decoded app icons, approved orange palette and no private-page cache')
