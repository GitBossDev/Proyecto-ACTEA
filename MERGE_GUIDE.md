# 🔀 Guía de Merge: DesarrolloBackEnd → main

**Fecha:** 31 de Enero, 2026  
**Objetivo:** Integrar todo el trabajo de backend en la rama main con el menor riesgo posible

---

## 📊 Análisis de la Situación

### Estado Actual

```
main (actualizada)
├─ docker-compose.yaml (versión simple con serversideup/php)
└─ docker/common/ y docker/production/ (estructura existente)

DesarrolloBackEnd (10 commits adelante)
├─ docker-compose.yml (versión completa: app+db+minio+libretranslate)
├─ Dockerfile (multi-stage build optimizado)
├─ docker/entrypoint.sh
├─ docker/nginx/
├─ docker/supervisor/
├─ Toda la aplicación Laravel con Filament
└─ API REST, normalizacion BD, etc.
```

### Conflictos Potenciales Identificados

1. **docker-compose.yaml vs docker-compose.yml** - Archivos diferentes con mismo propósito
2. **docker/** - Estructuras diferentes en ambas ramas
3. **.env.example** - Posibles diferencias en variables
4. **README.md** - Posibles cambios en ambas ramas

---

## 🎯 Estrategia de Merge

Vamos a usar un **merge con estrategia "ours" inicial** y luego resolver manualmente los conflictos, priorizando el trabajo de `DesarrolloBackEnd` que es más completo.

---

## 📝 Paso a Paso

### Paso 1: Crear Backup de Seguridad

```bash
# Crear rama de backup por si algo sale mal
git branch backup-main main
git branch backup-backend DesarrolloBackEnd

# Verificar
git branch
```

**✅ Resultado esperado:** Debes ver las ramas `backup-main` y `backup-backend`

---

### Paso 2: Asegurar que estás en main actualizada

```bash
# Ya estás en main y actualizada, pero por si acaso:
git checkout main
git pull origin main

# Verificar estado limpio
git status
```

**✅ Resultado esperado:** `On branch main`, `working tree clean`

---

### Paso 3: Intentar el Merge

```bash
# Hacer merge de DesarrolloBackEnd hacia main
git merge DesarrolloBackEnd --no-ff -m "merge: integrar desarrollo completo de backend"
```

**⚠️ NOTA:** Muy probablemente habrá conflictos. No te preocupes, es normal.

**Posibles resultados:**

#### A) Merge automático exitoso ✅
```
Auto-merging ...
Merge made by the 'recursive' strategy.
```
→ Pasar a **Paso 5** (Verificación)

#### B) Conflictos detectados ⚠️
```
Auto-merging docker-compose.yml
CONFLICT (content): Merge conflict in ...
Automatic merge failed; fix conflicts and then commit the result.
```
→ Continuar a **Paso 4**

---

### Paso 4: Resolver Conflictos (Si los hay)

#### 4.1 Ver qué archivos tienen conflictos

```bash
git status
```

**Ejemplo de salida:**
```
Unmerged paths:
  both modified:   docker-compose.yml
  both modified:   .env.example
  both added:      docker/nginx/default.conf
```

#### 4.2 Estrategia de Resolución por Archivo

##### **docker-compose.yml vs docker-compose.yaml**

**Decisión:** Mantener `docker-compose.yml` de DesarrolloBackEnd (más completo) y eliminar `docker-compose.yaml` de main.

```bash
# Aceptar versión de DesarrolloBackEnd
git checkout DesarrolloBackEnd -- docker-compose.yml

# Eliminar versión antigua de main
git rm docker-compose.yaml

# Verificar
git status
```

##### **docker/ (conflictos de estructura)**

**Decisión:** Mantener estructura de DesarrolloBackEnd.

```bash
# Si hay conflictos en docker/nginx/ o docker/supervisor/
git checkout DesarrolloBackEnd -- docker/

# Nota: Esto sobrescribirá docker/common/ y docker/production/ de main
# Si necesitas conservar algo de esas carpetas, hazlo manualmente antes
```

**⚠️ IMPORTANTE:** Si main tiene configuraciones en `docker/common/` o `docker/production/` que necesitas, haz backup manual:

```bash
# Antes de sobrescribir, copiar a temporal
cp -r docker/common ../backup-docker-common
cp -r docker/production ../backup-docker-production

# Luego proceder con el checkout
git checkout DesarrolloBackEnd -- docker/
```

##### **README.md**

**Decisión:** Mantener versión de DesarrolloBackEnd (actualizada con toda la documentación).

```bash
git checkout DesarrolloBackEnd -- README.md
```

##### **.env.example**

**Decisión:** Mantener versión de DesarrolloBackEnd.

```bash
git checkout DesarrolloBackEnd -- .env.example
```

##### **Otros archivos**

Para cualquier otro conflicto no listado:

**Regla general:** Priorizar DesarrolloBackEnd porque tiene el desarrollo completo.

```bash
# Ver contenido del archivo en conflicto
cat archivo_en_conflicto.txt

# Si quieres versión de DesarrolloBackEnd:
git checkout DesarrolloBackEnd -- archivo_en_conflicto.txt

# Si quieres versión de main:
git checkout main -- archivo_en_conflicto.txt

# Si necesitas editar manualmente:
code archivo_en_conflicto.txt  # Editar y resolver marcas <<<<< ===== >>>>>
git add archivo_en_conflicto.txt
```

#### 4.3 Marcar conflictos como resueltos

```bash
# Después de resolver cada archivo
git add .

# Verificar que no quedan conflictos
git status
```

**✅ Resultado esperado:**
```
All conflicts fixed but you are still merging.
```

#### 4.4 Completar el merge

```bash
git commit -m "merge: integrar desarrollo completo de backend con resolución de conflictos"
```

---

### Paso 5: Verificación Post-Merge

#### 5.1 Verificar estructura de archivos

```bash
# Ver archivos creados/modificados
git log --oneline -1
git show --name-status
```

#### 5.2 Verificar que todo esté presente

```bash
# Verificar archivos críticos
ls -la | grep -E "(Dockerfile|docker-compose|README)"
ls -la docker/
ls -la app/
ls -la database/migrations/
```

**✅ Checklist de archivos esperados:**

```
✅ Dockerfile
✅ docker-compose.yml (NO docker-compose.yaml)
✅ .dockerignore
✅ docker/
   ✅ entrypoint.sh
   ✅ nginx/
      ✅ nginx.conf
      ✅ default.conf
   ✅ supervisor/
      ✅ supervisord.conf
✅ README.md
✅ SETUP_GUIDE.md
✅ PROJECT_DOCUMENTATION.md
✅ COOLIFY_DEPLOYMENT.md
✅ .env.example
✅ .env.coolify.example
✅ app/
✅ database/migrations/
✅ routes/api.php
```

#### 5.3 Revisar archivos sensibles

**README.md:**
```bash
head -20 README.md
```
Debe mostrar el README actualizado con documentación completa.

**docker-compose.yml:**
```bash
head -30 docker-compose.yml
```
Debe incluir: app, db, minio, libretranslate.

**Dockerfile:**
```bash
head -20 Dockerfile
```
Debe tener multi-stage build.

#### 5.4 Verificar que no quedaron archivos duplicados

```bash
# Buscar posibles duplicados
find . -name "docker-compose.*" -not -path "./vendor/*" -not -path "./node_modules/*"
```

**✅ Resultado esperado:** Solo `docker-compose.yml`

---

### Paso 6: Prueba Local (CRÍTICO)

Antes de pushear, probar que todo funciona:

```bash
# Limpiar containers antiguos
docker-compose down -v

# Construir nuevas imágenes
docker-compose build

# Levantar servicios
docker-compose up -d

# Ver logs
docker-compose logs -f app
```

**✅ Verificaciones:**

1. **App inicia correctamente:**
   ```bash
   docker ps
   ```
   Deben estar: `actea_app`, `actea_db`, `actea_minio`, `actea_libretranslate`

2. **Migraciones se ejecutaron:**
   ```bash
   docker exec -it actea_app php artisan migrate:status
   ```

3. **API responde:**
   ```bash
   curl http://localhost:8000/api/news
   ```

4. **Panel admin accesible:**
   ```
   http://localhost:8000/admin
   ```

**❌ Si algo falla:**

```bash
# Ver logs detallados
docker-compose logs app
docker-compose logs db

# Revisar errores
docker exec -it actea_app php artisan
```

---

### Paso 7: Push a Repositorio

Una vez verificado que todo funciona localmente:

```bash
# Push de main con el merge
git push origin main

# Opcional: Push de la rama DesarrolloBackEnd actualizada
git checkout DesarrolloBackEnd
git merge main  # Fast-forward para sincronizar
git push origin DesarrolloBackEnd
```

---

## 🆘 Plan de Rollback (Si algo sale muy mal)

### Opción 1: Revertir el merge (antes de push)

```bash
# Deshacer el último commit (el merge)
git reset --hard HEAD~1

# Verificar
git log --oneline -5
```

### Opción 2: Usar las ramas de backup

```bash
# Restaurar main desde backup
git checkout main
git reset --hard backup-main

# Restaurar DesarrolloBackEnd desde backup
git checkout DesarrolloBackEnd
git reset --hard backup-backend
```

### Opción 3: Revertir después de push

```bash
# Crear commit que revierte el merge
git revert -m 1 HEAD

# Push del revert
git push origin main
```

---

## 📋 Checklist Final

Antes de considerar el merge completo:

- [ ] Merge realizado sin errores de Git
- [ ] Todos los conflictos resueltos
- [ ] `docker-compose.yml` es el correcto (con 4 servicios)
- [ ] No existe `docker-compose.yaml` duplicado
- [ ] Dockerfile presente y correcto
- [ ] Estructura docker/ correcta (entrypoint, nginx, supervisor)
- [ ] README.md actualizado
- [ ] Documentación completa presente (SETUP_GUIDE, PROJECT_DOCUMENTATION, COOLIFY_DEPLOYMENT)
- [ ] `docker-compose build` exitoso
- [ ] `docker-compose up -d` exitoso
- [ ] Todos los containers corriendo
- [ ] Migraciones ejecutadas
- [ ] API responde en http://localhost:8000/api/news
- [ ] Panel admin accesible en http://localhost:8000/admin
- [ ] Push realizado a origin/main
- [ ] Coolify puede detectar y desplegar (verificar después)

---

## 🎓 Mejores Prácticas para Futuros Merges

1. **Hacer merges frecuentes** - Evita divergencias grandes
2. **Comunicación del equipo** - Avisar antes de hacer cambios en archivos críticos
3. **Feature branches pequeñas** - Más fáciles de mergear
4. **Testing antes de merge** - Siempre probar localmente
5. **Pull requests** - Usar PRs para revisar código antes de mergear
6. **Backups** - Siempre crear ramas de backup antes de operaciones riesgosas

---

## 🔍 Comandos Útiles Durante el Proceso

```bash
# Ver estado del merge
git status

# Ver diferencias entre ramas
git diff main DesarrolloBackEnd

# Ver archivos que cambiaron en DesarrolloBackEnd
git diff --name-only main DesarrolloBackEnd

# Ver historial visual
git log --oneline --graph --all --decorate

# Abortar merge (si te arrepientes a mitad de camino)
git merge --abort

# Ver qué rama tiene qué commits
git log main..DesarrolloBackEnd --oneline
git log DesarrolloBackEnd..main --oneline
```

---

## ✅ Confirmación Final

Después de completar todos los pasos, confirma:

```bash
# En main
git log --oneline -5

# Debe mostrar:
# [hash] merge: integrar desarrollo completo de backend
# [hash] Preparacion para despliegue en Coolify...
# [hash] Premerge con main
# ...
```

---

**¡Éxito!** 🎉 El merge está completo y la rama main ahora tiene todo el desarrollo de backend listo para producción.

---

**Última actualización:** 31 de Enero, 2026
