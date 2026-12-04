# Registro de Parches Directos en Core (`D:\_ERP\Aureus\core`)

Este archivo documenta cualquier modificación realizada directamente dentro de `D:\_ERP\Aureus\core` para poder verificarla con `git diff` y volver a aplicarla después de actualizar el core.

---

## Parche #1 — Foto de perfil y actualización de avatar en `Profile`

**Fecha:** 2026-12-04  
**Problema original:**
1. `Profile::getUpdateProfileFormActions()` usaba `->action('updateProfile')` (renderizando `type="button"`), lo que omitía el bloqueo `x-on:submit="if (isProcessing) $event.preventDefault()"` de `profile.blade.php` y permitía guardar antes de que FilePond completara la sincronización de subida.
2. `FileUpload::make('avatar')` restringía tipos MIME (`jpeg,jpg,png,webp`), límite de `2048 KB` e incluía `->imageEditor()`.
3. `Profile::updateProfile()` intentaba leer/borrar `$user->avatar` (propiedad inexistente en `User`; la ruta real vive en `$user->partner->avatar`), no recargaba la relación `partner` tras guardar y solo redirigía si cambiaba el idioma (dejando el avatar de la barra superior desactualizado).
4. `Webkul\Security\Models\User` no implementaba el contrato oficial `Filament\Models\Contracts\HasAvatar` (`getFilamentAvatarUrl()`).
5. `config/livewire.php` no incluía `svg`, `avif`, `ico` ni `image/*` en `temporary_file_upload.rules`.

### Archivos modificados en `core/`

1. **[`core/plugins/webkul/support/src/Filament/Pages/Profile.php`](../core/plugins/webkul/support/src/Filament/Pages/Profile.php)**
   - `FileUpload::make('avatar')`: cambiado a `->acceptedFileTypes(['image/*'])`, `->maxSize(10240)` y sin `->imageEditor()`.
   - `updateProfile()`: usa `$previousAvatar = $user->partner?->avatar` para eliminar el archivo anterior en disco `public`, normaliza el nuevo valor en `$user->partner->avatar`, recarga `$user->unsetRelation('partner')` / `loadMissing('partner')`, y redirige con `if ($languageChanged || $avatarChanged)` para refrescar la barra superior.
   - `fillProfileForm()`: ejecuta `$user->loadMissing('partner')` antes de rellenar `avatar`.
   - `getUpdateProfileFormActions()`: cambiado `->action('updateProfile')` a `->submit('updateProfile')` para que sea `type="submit"` y respete `isProcessing` mientras FilePond procesa el archivo.

2. **[`core/plugins/webkul/security/src/Models/User.php`](../core/plugins/webkul/security/src/Models/User.php)**
   - Implementa `Filament\Models\Contracts\HasAvatar` con `getFilamentAvatarUrl(): ?string` devolviendo `$this->partner?->avatar_url`.

3. **[`core/config/livewire.php`](../core/config/livewire.php)**
   - `temporary_file_upload.rules`: agregados `svg,avif,ico` a `mimes:` e `image/*` a `mimetypes:`.

### Cómo verificar / exportar parches
```powershell
git -C D:\_ERP\Aureus\core status
git -C D:\_ERP\Aureus\core diff > D:\_ERP\Aureus\custom\core-patches.patch
```
