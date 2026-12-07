# 🤝 Guía de contribución

¡Gracias por querer mejorar **Style Geek Wear**! Este proyecto nació como trabajo académico y hoy se mantiene como plantilla open source para la comunidad.

Las contribuciones son bienvenidas en forma de:

- 🐞 Reportes de bugs
- 💡 Propuestas de nuevas funcionalidades
- 📖 Mejoras de documentación
- 🌐 Traducciones
- 🎨 Mejoras de UI/UX
- ⚙️ Refactors y pruebas

---

## 📋 Antes de empezar

1. Revisa los [issues abiertos](https://github.com/Jetbear69/style-geekwear/issues) para no duplicar trabajo.
2. Para cambios grandes, abre primero un **issue** describiendo el problema o la propuesta.
3. Para cambios pequeños (typos, documentación), puedes ir directo al Pull Request.

---

## 🛠️ Preparar el entorno

### Backend (Laravel)

```bash
git clone https://github.com/Jetbear69/style-geekwear.git
cd style-geekwear/style
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

### App móvil (Flutter)

```bash
cd style-geekwear/style_ops
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000
```

> ⚠️ Nunca subas tu archivo `.env`, credenciales de Firebase ni llaves privadas.

---

## 🌿 Flujo de trabajo con Git

1. Haz un **fork** del repositorio.
2. Crea una rama descriptiva desde `main`:

```bash
git checkout -b feature/mi-mejora
# o
git checkout -b fix/carrito-cupon-vencido
```

3. Realiza tus cambios en commits pequeños.
4. Sigue el formato de [Conventional Commits](https://www.conventionalcommits.org/es/):

| Prefijo | Uso |
| --- | --- |
| `feat:` | Nueva funcionalidad |
| `fix:` | Corrección de bug |
| `docs:` | Documentación |
| `style:` | Formato (sin cambio lógico) |
| `refactor:` | Reestructuración de código |
| `test:` | Pruebas |
| `chore:` | Tareas de mantenimiento |

Ejemplo:

```bash
git commit -m "fix: validar vencimiento del cupón en el carrito"
```

5. Sube tu rama y abre un **Pull Request** contra `main`.

---

## ✅ Checklist del Pull Request

- [ ] El código compila y la aplicación arranca.
- [ ] Ejecuté `php artisan test` y las pruebas pasan.
- [ ] Ejecuté `./vendor/bin/pint` (estilo PHP).
- [ ] Ejecuté `flutter analyze` (si toqué la app móvil).
- [ ] No incluí secretos, datos personales ni archivos generados.
- [ ] Actualicé la documentación o el `CHANGELOG.md` si corresponde.

---

## 🎨 Estilo de código

### PHP / Laravel
- PSR-12 vía [Laravel Pint](https://laravel.com/docs/pint).
- Controladores delgados; lógica en `app/Services` o `app/Support`.
- Validaciones en Form Requests.
- Textos de interfaz en español.

### Blade
- Tailwind por CDN en la tienda (sin rebuild para clases nuevas).
- Componentes reutilizables en `resources/views/components`.

### Dart / Flutter
- `dart format .`
- Widgets divididos por feature en `lib/src/features`.

---

## 🧪 Pruebas

```bash
cd style
php artisan test --compact
```

Si agregas una funcionalidad, incluye al menos una prueba de feature que cubra el flujo principal.

---

## 📝 Convenciones de issues

Usa las plantillas disponibles:

- **Bug report** → para errores reproducibles.
- **Feature request** → para ideas y mejoras.

Incluye capturas o logs cuando aporten contexto.

---

## 📜 Código de conducta

Al participar aceptas nuestro [Código de Conducta](CODE_OF_CONDUCT.md). Sé respetuoso y constructivo.

---

## 💬 ¿Dudas?

Abre un issue con la etiqueta `question` o escríbenos a **soporte@tutienda.com**.
