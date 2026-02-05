# Documentación de Implementación: Autenticación LDAP en Arquitectura Dockerizada (Coolify)

**Fecha:** 5 de Febrero de 2026  
**Proyecto:** Despliegue de Aplicación Web con Autenticación Centralizada  
**Plataforma:** Coolify (Docker)

---

## 1. Introducción y Objetivos
El objetivo de esta implementación es asegurar el acceso a la aplicación web mediante una autenticación centralizada utilizando el protocolo LDAP. Se sustituye el acceso público por un bloqueo a nivel de servidor web que exige credenciales válidas antes de permitir la carga de la aplicación.

Esta configuración cumple estrictamente con los requisitos académicos establecidos:
* **Servidor LAMP:** Uso de Apache como servidor web principal
* **Bloqueo Nivel Servidor:** Implementación de `mod_authnz_ldap` para restringir el acceso antes de llegar a PHP.
* **Infraestructura:** Despliegue mediante contenedores (Docker) gestionados en Coolify.

---

## 2. Evolución de la Arquitectura (Solución de Problemas)

Para llegar a la solución final estable en Coolify, se realizaron las siguientes adaptaciones críticas:

### 2.1. Migración de Nginx (LEMP) a Apache (LAMP)
* **Situación Inicial:** Se utilizaba una imagen `php:8.2-fpm-alpine` con Nginx.
* **Problema:** Nginx (versión Open Source) no soporta nativamente las directivas de autenticación LDAP (`AuthBasicProvider ldap`, `AuthLDAPURL`) requeridas por la documentación del reto.
* **Solución:** Se migró a la imagen base `php:8.2-apache`. Esto permite usar los módulos nativos de Apache (`authnz_ldap`) integrados con PHP en el mismo contenedor.

### 2.2. Inyección Dinámica de Configuración (Adaptación a Coolify)
* **Problema:** En Coolify, montar archivos de configuración locales (como `apache-ldap.conf`) mediante volúmenes es complejo y propenso a errores, ya que las variables de entorno (`${LDAP_URL}`) a veces no se interpolan correctamente en archivos estáticos.
* **Solución:** Se implementó un script de arranque (`start.sh`) dentro del `Dockerfile`. Este script genera el archivo de configuración de Apache (`000-default.conf`) **en tiempo de ejecución**, asegurando que las contraseñas y URLs configuradas en el panel de Coolify se inyecten correctamente antes de iniciar el servidor.

### 2.3. Corrección de Sintaxis Dockerfile
* **Problema:** El uso de comentarios dentro de bloques multilinea (`RUN ... && \ # comentario`) rompía la construcción de la imagen.
* **Solución:** Se limpió el `Dockerfile` agrupando los comandos de generación de texto y eliminando comentarios internos en los bloques de ejecución.

---

## 3. Implementación Técnica

### 3.1. Archivo `docker-compose.yml`

Este archivo define la orquestación de los contenedores. Se añade el servidor OpenLDAP y la interfaz de gestión, y se pasan las variables necesarias a la aplicación.

  ## 4. Guía de configuración en Coolify 
Para que el despliegue funcione, es imperativo configurar las siguientes Environment Variables en el panel de Coolify para el servicio app.

### 4.1. Valores de las Variables

LDAP_ADMIN_PASSWORD	TuContraseñaSegura	Contraseña maestra que se creará en OpenLDAP.
LDAP_BIND_PASSWORD	TuContraseñaSegura	Debe ser idéntica a la anterior. Es la que usa Apache para conectarse.
LDAP_BIND_DN	cn=admin,dc=actea,dc=local	Usuario administrador. dc=actea,dc=local coincide con LDAP_DOMAIN.
LDAP_URL	ldap://openldap:389/dc=actea,dc=local?uid?sub?(objectClass=*)	URL interna de Docker. openldap es el nombre del servicio.