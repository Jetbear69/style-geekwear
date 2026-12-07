# 🔐 Política de seguridad

## Versiones soportadas

| Versión | Soportada |
| --- | --- |
| `1.x` | ✅ |

## Reportar una vulnerabilidad

Si encuentras una vulnerabilidad de seguridad, **no abras un issue público**. Escríbenos a:

**soporte@tutienda.com**

Incluye:

- Descripción del problema y su impacto.
- Pasos para reproducirlo.
- Versión o commit afectado.
- Evidencia (logs, capturas o PoC) si es posible.
- Cómo te gustaría ser acreditado (opcional).

Nos comprometemos a:

1. Confirmar la recepción en un plazo de **72 horas**.
2. Investigar y mantenerte informado del avance.
3. Publicar una corrección y, si corresponde, un aviso de seguridad.
4. Acreditar tu reporte si así lo deseas.

## Buenas prácticas para despliegues

- Mantén `APP_DEBUG=false` en producción.
- Rota `APP_KEY` solo con un plan de migración de datos cifrados.
- Nunca versiones `.env`, `firebase-service-account.json` ni `google-services.json`.
- Usa HTTPS y cookies seguras.
- Configura el modo **sandbox** de Mercado Pago solo para pruebas.
- Revisa periódicamente `composer audit` y `flutter pub outdated`.
- Restringe el acceso SSH y usa claves en lugar de contraseñas.

## Alcance

Esta política cubre el código de este repositorio. No cubre servicios de terceros (Mercado Pago, Firebase, hosting) ni la configuración específica de tu despliegue.
