"""Prueba HTTP + MariaDB aislada: nunca modifica las bases del usuario."""
from pathlib import Path
from concurrent.futures import ThreadPoolExecutor
import subprocess,urllib.request as http,urllib.error,urllib.parse as url,http.cookiejar as cookies
import json,os,re,time,uuid,base64,secrets
ROOT=Path(__file__).resolve().parents[1]
WEB_ROOT=Path(os.environ.get('DEVSHARK_TEST_WEB_ROOT',str(ROOT))).resolve()
PHP=r'C:\xampp\php\php.exe'
context=subprocess.check_output([PHP,str(ROOT/'tests/setup_mobile.php'),'empty'],cwd=ROOT).decode().strip()
state=json.loads(Path(context).read_text())
env=os.environ.copy()
env.update(DEVSHARK_DB_HOST='127.0.0.1',DEVSHARK_DB_NAME=state['database'],DEVSHARK_DB_USER=env.get('DEVSHARK_TEST_DB_USER','root'),DEVSHARK_DB_PASSWORD=env.get('DEVSHARK_TEST_DB_PASSWORD',''),DEVSHARK_DB_PORT='3306',DEVSHARK_ENV='local',DEVSHARK_MAIL_TRANSPORT='log',DEVSHARK_STORAGE_PATH=str(Path(state['directory'])/'files'),DEVSHARK_BASE_PATH='')
env.update(DEVSHARK_DB_CONFIG_PATH=str(Path(state['directory'])/'db.local.php'),
    DEVSHARK_MAIL_CONFIG_PATH=str(Path(state['directory'])/'mail.local.php'),
    DEVSHARK_SETUP_LOCK_PATH=str(Path(state['directory'])/'setup.completed'))
if WEB_ROOT!=ROOT:
    for key in ('DEVSHARK_DB_CONFIG_PATH','DEVSHARK_MAIL_CONFIG_PATH','DEVSHARK_SETUP_LOCK_PATH'):env.pop(key,None)
BASE='http://127.0.0.1:8087'
servers=[]
(Path(state['directory'])/'uploads').mkdir(exist_ok=True)
png=base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jXioAAAAASUVORK5CYII=')
email='integration-'+state['run']+'@example.test'
password='Owner-'+secrets.token_hex(10)
def req(method,path,data=None,token=None,files=None,fields=None,expected=200,headers=None,port=8087):
    hdr=dict(headers or {});body=None
    if token:hdr['Authorization']='Bearer '+token
    if files is not None:
        boundary='DevShark'+uuid.uuid4().hex;parts=[]
        for k,v in (fields or {}).items():parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode())
        for k,(mime,name,content) in files.items():parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{k}"; filename="{name}"\r\nContent-Type: {mime}\r\n\r\n'.encode()+content+b'\r\n')
        body=b''.join(parts)+f'--{boundary}--\r\n'.encode();hdr['Content-Type']='multipart/form-data; boundary='+boundary
    elif data is not None:body=json.dumps(data).encode();hdr['Content-Type']='application/json'
    try:
        response=http.urlopen(http.Request(f'http://127.0.0.1:{port}/api/v1/'+path,data=body,headers=hdr,method=method),timeout=20)
        status=response.status;raw=response.read()
    except urllib.error.HTTPError as error:status=error.code;raw=error.read()
    try:result=json.loads(raw) if raw else None
    except ValueError:result=raw.decode(errors='replace')
    assert status==expected,(method,path,status,expected,result)
    return result
def doc(name):return ('image/png',name+'.png',png)
def get(page):return web.open(BASE+'/index.php?page='+page,timeout=20).read().decode()
def post(action,**fields):
    request=http.Request(BASE+'/index.php?page=gestion-guardar',data=url.urlencode({'_token':csrf,'accion':action,**fields}).encode(),method='POST')
    text=web.open(request,timeout=20).read().decode()
    assert 'flash-error' not in text,(action,re.findall(r'flash-error[^>]*>(.*?)<',text))
    return text
try:
    for port in (8087,8088):
        log=open(Path(state['directory'])/f'php-{port}.log','wb')
        p=subprocess.Popen([PHP,'-d','display_errors=0','-d','upload_tmp_dir='+str(Path(state['directory'])/'uploads'),'-S',f'127.0.0.1:{port}','utils/dev-router.php'],cwd=WEB_ROOT,env=env,stdout=log,stderr=log,creationflags=0x08000000)
        servers.append((p,log))
    web=http.build_opener(http.HTTPCookieProcessor(cookies.CookieJar()))
    for _ in range(50):
        try:
            html=web.open(BASE+'/setup.php',timeout=5).read().decode()
            break
        except (urllib.error.URLError,ConnectionError):time.sleep(.1)
    else:raise AssertionError('No inició el servidor')
    setup_csrf=re.search(r'name="_token" value="([^"]+)"',html).group(1)
    setup_key=re.search(r'^([a-f0-9]{64})$',(ROOT/'outputs/CLAVE_INSTALACION.txt').read_text(encoding='utf-8'),re.M).group(1)
    payload={'_token':setup_csrf,'clave_instalacion':setup_key,'db_host':'127.0.0.1','db_name':state['database'],
        'db_user':env.get('DEVSHARK_TEST_DB_USER','root'),'db_password':env.get('DEVSHARK_TEST_DB_PASSWORD',''),
        'admin_login':'admin-test','admin_name':'Administrador de prueba','admin_password':state['password'],
        'admin_confirm':state['password'],'mail_from':'integration@example.test'}
    invalid=dict(payload,clave_instalacion='0'*64)
    invalid_html=web.open(http.Request(BASE+'/setup.php',data=url.urlencode(invalid).encode(),method='POST')).read().decode()
    assert 'La clave de instalación no es correcta' in invalid_html
    request=http.Request(BASE+'/setup.php',data=url.urlencode(payload).encode(),method='POST')
    html=web.open(request,timeout=20).read().decode()
    assert 'La base y tu administrador quedaron configurados' in html,html
    assert 'La instalación está cerrada' in web.open(BASE+'/setup.php').read().decode()
    req('GET','health')
    print('OK: instalador protegido y creación de base/esquema/administrador',flush=True)
    req('GET','user/perfil',expected=401)
    req('POST','health',data={},expected=405)
    req('GET','missing',expected=404)
    web=http.build_opener(http.HTTPCookieProcessor(cookies.CookieJar()))
    csrf=re.search(r'name="_token" value="([^"]+)"',get('login')).group(1)
    request=http.Request(BASE+'/index.php?page=do_login',data=url.urlencode({'_token':csrf,'login':'admin-test','password':state['password']}).encode(),method='POST')
    assert 'Todo bajo control' in web.open(request).read().decode()
    csrf=re.search(r'name="_token" value="([^"]+)"',get('gestion-institucional')).group(1)
    post('crear-periodo',nombre='TEST-'+state['run'],inicio=state['year']+'-01-01',fin=state['year']+'-12-31',activar='1')
    post('crear-guardia',nombre='Guardia de prueba',identificador='guard-test',password=state['guardPassword'])
    denied=req('POST','auth/login',data={'login':'admin-test','password':state['password']},expected=403)
    assert denied['code']=='WEB_ACCOUNT' and 'token' not in denied
    guard=req('POST','auth/login',data={'login':'guard-test','password':state['guardPassword'],'role':'PROPIETARIO'})
    assert guard['role']=='GUARDIA' and guard['userId']>0 and guard['changePassword'];gt=guard['token']
    saved_guard=req('GET','auth/session',token=gt)
    assert saved_guard['role']=='GUARDIA' and saved_guard['changePassword'] and 'token' not in saved_guard
    req('GET','guard/resumen-hoy?caseta=Caseta%20Eje%20Central',token=gt,expected=403)
    req('POST','auth/change-password',data={'passwordActual':state['guardPassword'],'passwordNueva':'Changed-'+secrets.token_hex(10)},token=gt,expected=204)
    assert not req('GET','auth/session',token=gt)['changePassword']
    req('GET','user/perfil',token=gt,expected=403)
    print('OK: administración web, padrón y guardia',flush=True)
    fields={'nombre':'Propietario de prueba','boleta':'2026999991','correo':email,'password':password,'avisoAceptado':'1',
            'tipoUsuario':'ESTUDIANTE','role':'GUARDIA','owner_review_status':'APPROVED'}
    docs={'ine':doc('ine-prueba'),'credencial':doc('credencial-prueba')}
    req('POST','user/auth/registro',fields=fields,files={},expected=400)
    application=req('POST','user/auth/registro',fields=fields,files=docs,expected=201)
    assert application['estadoCuenta']=='EN_REVISION' and application['aprobacionRequerida']
    assert not application['verificacionRequerida'] and 'token' not in application
    owner_id=application['userId']
    req('POST','user/auth/registro',fields=fields,files=docs,expected=409)
    pending=req('POST','auth/login',data={'login':email,'password':password},expected=403)
    assert pending['code']=='ACCOUNT_PENDING_REVIEW' and 'token' not in pending
    post('estado-usuario',id=owner_id,estado='ACTIVE',motivo='La activación no sustituye la revisión documental')
    req('POST','auth/login',data={'login':email,'password':password},expected=403)
    req('POST','user/auth/login',data={'correo':email,'password':password},expected=403)
    for old in ['verificar','verificar/reenviar','recuperar','recuperar/confirmar']:
        assert req('POST','user/auth/'+old,data={'correo':email,'codigo':'000000'},expected=410)['code']=='EMAIL_FLOW_REMOVED'
    # Una sesión web anónima tampoco puede aprobar la solicitud.
    anonymous=http.build_opener(http.HTTPCookieProcessor(cookies.CookieJar()))
    login_html=anonymous.open(BASE+'/index.php?page=login').read().decode()
    anon_csrf=re.search(r'name="_token" value="([^"]+)"',login_html).group(1)
    anonymous.open(http.Request(BASE+'/index.php?page=gestion-guardar',data=url.urlencode({
        '_token':anon_csrf,'accion':'revisar-propietario','id':owner_id,'decision':'APPROVED','documentos_revisados':'1'}).encode(),method='POST')).read()
    req('POST','auth/login',data={'login':email,'password':password},expected=403)
    detail=get('registro-detalle&tipo=usuario&id='+str(owner_id))
    assert 'Aprobar cuenta' in detail and 'INE' in detail and 'CREDENCIAL' in detail
    # Sin confirmar la revisión documental, la aprobación se rechaza.
    failed=http.Request(BASE+'/index.php?page=gestion-guardar',data=url.urlencode({
        '_token':csrf,'accion':'revisar-propietario','id':owner_id,'decision':'APPROVED'}).encode(),method='POST')
    assert 'Confirma que revisaste' in web.open(failed).read().decode()
    post('revisar-propietario',id=owner_id,decision='REJECTED',motivo='Documento sintético por revisar')
    rejected=req('POST','auth/login',data={'login':email,'password':password},expected=403)
    assert rejected['estadoCuenta']=='RECHAZADA' and rejected['motivoRevision']=='Documento sintético por revisar'
    # Corregir el correo en la revisión conserva la misma cuenta y documentos.
    initial_email=email
    email='approved-'+state['run']+'@example.test'
    post('revisar-propietario',id=owner_id,decision='APPROVED',documentos_revisados='1',correo=email,motivo='INE y credencial revisadas')
    req('POST','auth/login',data={'login':initial_email,'password':password},expected=401)
    assert fields['boleta'] in get('padron')
    print('OK: solicitud abierta, documentos, revisión, rechazo, aprobación y corrección de correo sin códigos',flush=True)
    user=req('POST','auth/login',data={'login':email.upper(),'password':password,'role':'GUARDIA'})
    assert user['role']=='PROPIETARIO' and user['userId']==owner_id and not user['changePassword'];ut=user['token']
    saved_owner=req('GET','auth/session',token=ut)
    assert saved_owner['role']=='PROPIETARIO' and saved_owner['userId']==user['userId']
    assert saved_owner['estadoMoto']=='SIN_MOTO'
    print('OK: login único, rol del servidor, restauración y permisos de cada cuenta',flush=True)
    req('POST','guard/validar',data={'token':'bad','caseta':'Caseta Eje Central'},token=ut,expected=403)
    req('GET','user/qr',token=ut,expected=409)
    assert req('GET','user/perfil',token=ut)['vigente']
    motos=[]
    uploads={'foto':doc('moto'),'fotoPlaca':doc('placa'),'tarjeta':doc('tarjeta')}
    for suffix in (state['run'][:6],state['run'][6:]):
        motos.append(req('POST','user/moto',fields={'placa':'IT-'+suffix.upper(),'marca':'Marca prueba','modelo':'Modelo prueba','color':'Azul'},files=uploads,token=ut,expected=201))
    req('POST','user/moto',fields={'placa':'IT-EXTRA','marca':'Test','modelo':'Test','color':'Test'},files=uploads,token=ut,expected=403)
    assert len(req('GET','user/motos',token=ut))==2
    assert motos[0]['placa'] in get('motocicletas')
    for m in motos:post('estado-moto',id=m['id'],estado='APPROVED',motivo='Documentos sintéticos verificados')
    qr=req('GET','user/qr',token=ut)
    assert qr['token']==req('GET','user/qr',token=ut)['token'] and qr['segundosVigencia']>86400
    print('OK: registro, archivos, revisión, cupo, aprobación y QR fijo',flush=True)
    point='Caseta Eje Central'
    scans=[req('POST','guard/validar',data={'token':qr['token'],'caseta':point},token=gt) for _ in range(2)]
    candidate=scans[0]['motos'][0]
    movement={'scanId':candidate['scanId'],'caseta':point,'motoId':candidate['id']}
    photos={'fotoMoto':doc('entrada-moto'),'fotoPlaca':doc('entrada-placa')}
    key=uuid.uuid4().hex
    req('POST','guard/acceso',fields=movement,files=photos,token=gt,expected=400)
    req('POST','guard/acceso',fields=movement,files={},token=gt,headers={'Idempotency-Key':key},expected=400)
    entry=req('POST','guard/acceso',fields=movement,files=photos,token=gt,headers={'Idempotency-Key':key},expected=201)
    assert entry==req('POST','guard/acceso',fields=movement,files=photos,token=gt,headers={'Idempotency-Key':key},expected=201)
    assert entry['tipo']=='ENTRADA'
    stale=next(m for m in scans[1]['motos'] if m['id']==candidate['id'])
    req('POST','guard/acceso',fields={'scanId':stale['scanId'],'caseta':point,'motoId':stale['id']},files=photos,token=gt,headers={'Idempotency-Key':uuid.uuid4().hex},expected=409)
    assert entry['placa'] in get('dentro')
    req('DELETE',f"user/moto/{candidate['id']}",token=ut,expected=409)
    assert req('GET','guard/resumen-hoy?caseta='+url.quote(point),token=gt)['entradas']==1
    scan=req('POST','guard/validar',data={'token':qr['token'],'caseta':'Caseta Wilfrido Massieu'},token=gt)
    assert {m['tipo'] for m in scan['motos']}=={'ENTRADA','SALIDA'}
    selected=next(m for m in scan['motos'] if m['id']==candidate['id'])
    record=req('POST','guard/acceso',fields={'scanId':selected['scanId'],'caseta':'Caseta Wilfrido Massieu','motoId':selected['id']},files={},token=gt,headers={'Idempotency-Key':uuid.uuid4().hex},expected=201)
    assert record['tipo']=='SALIDA' and len(req('GET','user/historial',token=ut))==2
    assert req('POST','guard/acceso',fields=movement,files=photos,token=gt,headers={'Idempotency-Key':key},expected=201)==entry
    assert 'No hay motocicletas dentro' in get('dentro')
    print('OK: entrada, fotos, reintentos, estado por moto y salida en otra caseta',flush=True)
    scans=[req('POST','guard/validar',data={'token':qr['token'],'caseta':point},token=gt) for _ in range(2)]
    targets=[next(m for m in s['motos'] if m['id']==candidate['id']) for s in scans]
    def race(item):
        i,m=item
        try:return req('POST','guard/acceso',fields={'scanId':m['scanId'],'caseta':point,'motoId':m['id']},files=photos,token=gt,headers={'Idempotency-Key':uuid.uuid4().hex},expected=201,port=8087+i)
        except AssertionError as error:
            assert error.args[0][2]==409,error
            return None
    with ThreadPoolExecutor(max_workers=2) as pool:results=list(pool.map(race,enumerate(targets)))
    assert sum(r is not None for r in results)==1
    assert req('GET','guard/resumen-hoy?caseta='+url.quote(point),token=gt)['entradas']==2
    req('POST','guard/incidencia',data={'tipo':'REVISION','descripcion':'Evento sintético de integración','caseta':point,'placa':candidate['placa']},token=gt,expected=204)
    assert 'Evento sintético de integración' in get('incidencias')
    new_password='New-'+secrets.token_hex(10)
    post('restablecer-propietario',id=owner_id,password_nueva=new_password)
    req('GET','user/perfil',token=ut,expected=401)
    req('GET','auth/session',token=ut,expected=401)
    user=req('POST','auth/login',data={'login':email,'password':new_password})
    assert user['changePassword']
    req('GET','user/perfil',token=user['token'],expected=403)
    assert req('GET','auth/session',token=user['token'])['changePassword']
    final_password='Final-'+secrets.token_hex(10)
    req('POST','auth/change-password',data={'passwordActual':new_password,'passwordNueva':final_password},token=user['token'],expected=204)
    assert not req('GET','auth/session',token=user['token'])['changePassword']
    req('GET','user/perfil',token=user['token'])
    req('POST','auth/logout',token=user['token'],data={},expected=204)
    req('GET','user/perfil',token=user['token'],expected=401)
    req('GET','auth/session',token=user['token'],expected=401)
    assert candidate['placa'] in get('reportes-csv')
    assert 'OWNER_PASSWORD_RESET' in get('auditoria')
    print('OK: concurrencia, incidencias, recuperación, revocación y reportes',flush=True)
    print('INTEGRACIÓN COMPLETA: pruebas satisfactorias.',flush=True)
finally:
    for p,log in servers:
        p.terminate()
        try:p.wait(timeout=5)
        except subprocess.TimeoutExpired:p.kill()
        log.close()
    print('Base de pruebas aislada: '+state['database'],flush=True)
