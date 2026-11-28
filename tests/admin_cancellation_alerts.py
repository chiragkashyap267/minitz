"""Local HTTP checks for cancellation alert persistence, access and resolution."""
from pathlib import Path
import urllib.request,urllib.parse,http.cookiejar,sqlite3,uuid,re,json
root=Path(__file__).resolve().parents[1];base='http://127.0.0.1:8088'
def client():return urllib.request.build_opener(urllib.request.ProxyHandler({}),urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
a=client();guest=client();db=sqlite3.connect(root/'application/database/database.sqlite');db.execute('PRAGMA foreign_keys=ON');oid=None

def request(c,path,data=None):
 if data is not None:
  page=c.open(base+'/admin/login').read().decode();token=re.search(r'name="(?:_token|csrf-token)"(?: content| value)="([^"]+)"',page).group(1)
  data=urllib.parse.urlencode(dict(data,_token=token)).encode()
 return c.open(base+path,data,timeout=25)
try:
 r=request(guest,'/admin/notifications');assert r.url.endswith('/admin/login')
 request(a,'/admin/login',{'email':'preview@minitz.test','password':'Minitz-Preview-Only-2026!'})
 baseline=json.load(request(a,'/admin/notifications'))['pending_cancellations']
 tag=uuid.uuid4().hex;token=str(uuid.uuid4())
 oid=db.execute("INSERT INTO orders(token,checkout_token,name,email,phone,address,items,subtotal,total,status,payment_id,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)",(token,str(uuid.uuid4()),'Notification QA '+tag,'notification-'+tag+'@example.test','9990000000','Sample only','[]',1000,1000,'paid','pay_notice_'+tag,'2026-11-28 10:00:00','2026-11-28 10:00:00')).lastrowid
 qid=db.execute("INSERT INTO order_requests(order_id,kind,status,reason,created_at,updated_at) VALUES(?,?,?,?,?,?)",(oid,'cancel','requested','Cancellation alert QA','2026-11-28 10:00:00','2026-11-28 10:00:00')).lastrowid;db.commit()
 response=request(a,'/admin/notifications');assert 'no-store' in response.headers['Cache-Control'];payload=json.load(response);assert payload=={'pending_cancellations':baseline+1}
 page=request(a,'/admin/products').read().decode();assert 'admin-cancel-badge' in page and 'Cancellation request needs review' in page
 page=request(a,'/admin/orders?requests=cancel').read().decode();assert 'MZ-'+str(oid).zfill(5) in page and 'Cancellation requested' in page
 request(a,f'/admin/orders/{oid}/requests/{qid}',{'action':'approve','note':'Approved cancellation during local notification QA'})
 assert json.load(request(a,'/admin/notifications'))['pending_cancellations']==baseline
 assert db.execute('SELECT status FROM order_requests WHERE id=?',(qid,)).fetchone()[0]=='approved'
 page=request(a,'/admin/orders?requests=cancel').read().decode();assert 'MZ-'+str(oid).zfill(5) not in page
 print('PASS admin-only JSON count, no-store headers, pending request badges/filter across admin pages, resolved requests clear automatically; no external mail/refunds.')
finally:
 if oid is not None:db.execute('DELETE FROM orders WHERE id=?',(oid,));db.commit()
 db.close()
