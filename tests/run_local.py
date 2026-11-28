"""Run local suites sequentially, keeping login rate-limit state isolated per suite."""
import subprocess,sys,time,json,tempfile,sqlite3,re
from pathlib import Path
ROOT=Path(__file__).resolve().parents[1];PHP=r'C:\xampp\php\php.exe'
out=Path(tempfile.mkdtemp(prefix='minitz-test-results-'));results=[]
for name in ['smoke','admin_editing','admin_cancellation_alerts','homepage_experience','catalogue_editor','variants','pricing','blogs','broadcast','product_experience','community','contact','newsletter','password_reset','order_requests','tracking','commerce','fallback','youtube','payment','payment_return','payment_return_http','order_email','missing_settings','order_lifecycle','private_preview','private_test_checkout','mail_transport','production_mode']:
 subprocess.run([PHP,'application/artisan','cache:clear'],cwd=ROOT,capture_output=True,check=True)
 command=[PHP if name in ['youtube','payment','payment_return','payment_return_http','order_email','missing_settings','order_lifecycle','private_preview','private_test_checkout','mail_transport','production_mode'] else sys.executable,str(ROOT/'tests'/(name+('.php' if name in ['youtube','payment','payment_return','payment_return_http','order_email','missing_settings','order_lifecycle','private_preview','private_test_checkout','mail_transport','production_mode'] else '.py')))]
 started=time.monotonic();r=subprocess.run(command,cwd=ROOT,capture_output=True,text=True,encoding='utf-8',errors='replace')
 (out/(name+'.log')).write_text(r.stdout+r.stderr,encoding='utf-8')
 passed=r.returncode==0 and bool(re.search(r'^PASS ',r.stdout,re.M))
 results.append(dict(suite=name,passed=passed,seconds=round(time.monotonic()-started,2)))
 print(('PASS ' if passed else 'FAIL ')+name,flush=True)
 if not passed:print((r.stdout+r.stderr)[-2400:],flush=True)
(out/'results.json').write_text(json.dumps(results,indent=2));print('Results:',out,flush=True)
sys.exit(any(not row['passed'] for row in results))
