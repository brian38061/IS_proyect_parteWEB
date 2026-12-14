"""Empaqueta exclusivamente la web; preserva fuera datos y secretos del entorno."""
from pathlib import Path
import re,zipfile,hashlib,json,shutil,subprocess
ROOT=Path(__file__).resolve().parents[1]
OUT=ROOT/'outputs'
OUT.mkdir(exist_ok=True)
schema=(ROOT/'database/schema.sql').read_text(encoding='utf-8')
schema=re.sub(r'CREATE DATABASE IF NOT EXISTS devshark[^;]*;','',schema)
schema=schema.replace('USE devshark;','')
seed=(ROOT/'database/seeds/catalogos.sql').read_text(encoding='utf-8').replace('USE devshark;','')
migration=(ROOT/'database/migrations/001_mobile_integration.sql').read_text(encoding='utf-8')
migration+='\n'+(ROOT/'database/migrations/002_manual_owner_approval.sql').read_text(encoding='utf-8')
(ROOT/'database/instalacion_cpanel.sql').write_text('-- Alternativa manual: importar una vez en una base vacia ya seleccionada.\n'+schema+'\n'+seed+'\n'+migration,encoding='utf-8')
folders=['api','config','controllers','css','database','docs','img','includes','js','models','services','templates','utils','views']
files=[ROOT/name for name in ['index.php','setup.php','.htaccess','.user.ini']]
for folder in folders:
    for p in (ROOT/folder).rglob('*'):
        if not p.is_file() or '__pycache__' in p.parts:continue
        if p.suffix in ['.pyc','.zip','.apk','.log','.bak']:continue
        if p.parent==ROOT/'config' and (p.name.endswith('.local.php') or p.name=='setup.completed'):
            if p.name!='setup.local.php':continue
        files.append(p)
for folder in ['tmp','outputs','uploads','uploads/private']:
    for name in ['.htaccess','.gitkeep']:
        path=ROOT/folder/name
        if path.is_file():files.append(path)
private=[]
key_text=(OUT/'CLAVE_INSTALACION.txt').read_text(encoding='utf-8')
private.extend(re.findall(r'^([a-f0-9]{64})$',key_text,re.M))
app_key=ROOT/'config/security.local.php'
if app_key.exists():private.extend(re.findall(r"'app_key'\s*=>\s*'([^']+)'",app_key.read_text()))
setup=(ROOT/'config/setup.local.php').read_text()
assert 'setup_key_hash' in setup and "'setup_key'" not in setup
package=OUT/'DevShark_Web_cPanel.zip'
with zipfile.ZipFile(package,'w',zipfile.ZIP_DEFLATED) as archive:
    for p in sorted(set(files)):
        blob=p.read_bytes()
        if any(secret.encode() in blob for secret in private):
            raise RuntimeError('El archivo contiene un secreto de entorno: '+str(p.relative_to(ROOT)))
        archive.writestr(p.relative_to(ROOT).as_posix(),blob)
with zipfile.ZipFile(package) as archive:
    names=set(archive.namelist())
    for required in ['index.php','setup.php','config/setup.local.php','api/v1/.htaccess','uploads/private/.htaccess','tmp/.htaccess']:
        assert required in names,required
    assert not any(name.endswith(('db.local.php','security.local.php','mail.local.php','.apk')) for name in names)
android=Path(r'C:\Users\jchernandezm\AndroidStudioProjects\IS_project_parteAS-main\IS_project_parteAS-main')
source=android/'App/build/outputs/apk/debug/app-debug.apk'
if not source.is_file():raise RuntimeError('Falta compilar la aplicación única con :app:assembleDebug')
metadata=json.loads((source.parent/'output-metadata.json').read_text(encoding='utf-8'))
assert metadata['applicationId']=='com.brian.is_project_v100'
assert len(metadata['elements'])==1 and not metadata['elements'][0]['filters']
assert metadata['elements'][0]['versionName']=='1.3' and metadata['elements'][0]['versionCode']==4
assert 'productFlavors' not in (android/'App/build.gradle.kts').read_text(encoding='utf-8')
destination=OUT/'DevShark_1.3_Debug.apk'
shutil.copyfile(source,destination)
with zipfile.ZipFile(destination) as archive:
    assert any(b'https://devshark.com.mx/' in archive.read(name) for name in archive.namelist() if re.match(r'classes[0-9]*\.dex$',name))
apk={'file':destination.name,'applicationId':metadata['applicationId'],'versionName':'1.3','versionCode':4,
     'roles':['PROPIETARIO','GUARDIA'],'bytes':destination.stat().st_size,'sha256':hashlib.sha256(destination.read_bytes()).hexdigest()}
# Se conservan las entregas anteriores fuera de la lista principal, sin borrarlas.
archive_dir=(OUT/'anteriores').resolve()
assert archive_dir.is_relative_to(OUT.resolve())
for name in ['DevShark_Propietario_1.1_Debug.apk','DevShark_Guardia_1.1_Debug.apk','DevShark_1.2_Debug.apk']:
    old=(OUT/name).resolve()
    saved=archive_dir/name
    assert old.parent==OUT.resolve() and saved.resolve().is_relative_to(archive_dir)
    if old.is_file():
        archive_dir.mkdir(exist_ok=True)
        if saved.exists():
            assert hashlib.sha256(saved.read_bytes()).digest()==hashlib.sha256(old.read_bytes()).digest()
            raise RuntimeError('La versión anterior ya está respaldada; revisar el duplicado '+name)
        shutil.move(old,saved)
report={'web':{'file':package.name,'files':len(names),'bytes':package.stat().st_size,'sha256':hashlib.sha256(package.read_bytes()).hexdigest()},
        'android':apk,'domain':'https://devshark.com.mx/','api':'https://devshark.com.mx/api/v1/health'}
(OUT/'entrega.json').write_text(json.dumps(report,ensure_ascii=False,indent=2),encoding='utf-8')
print(json.dumps(report,ensure_ascii=False))
