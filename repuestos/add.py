# uso: python3 add.py 'CODIGO|descripcion|vehiculo|precio_usd|reemplazo|nota' ...
import json,sys,os
f=os.path.join(os.path.dirname(__file__),'resultados.json')
d=json.load(open(f)) if os.path.exists(f) else {}
for a in sys.argv[1:]:
    p=(a.split('|')+['']*6)[:6]
    d[p[0]]=dict(desc=p[1],veh=p[2],usd=p[3],reemp=p[4],nota=p[5])
json.dump(d,open(f,'w'),indent=1,ensure_ascii=False); print(len(d))
