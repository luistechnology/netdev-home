# Manual del Portal de Clientes / Client Portal Manual

**ReDY · Redes del Yaque — bowLink — Flume Dominicana**
Versión 2.1 · Actualizado 26 de diciembre de 2026 / Updated December 26, 2026

**Novedades v2.1 (26 dic 2026):** Google SSO + SMTP **configurados y probados** en los 3 portales (bowLink, ReDY, Flume): botón “Continue with Google” activo, email de prueba enviado OK. Requisito del servidor: extensión PHP **openssl** (y curl) activada en Web Station. Versión anterior archivada en `archive/portal-manual-guia-v2.0-2026-12-26.*`.

**Novedades v2.0:** URLs limpias `/securelogin/` (sin `.php` visible), confirmación de email, “Continue with Google” (SSO), página de privacidad `/privacy/` y ajustes de email/Google en el panel admin.

**What's new in v2.1 (Dec 26, 2026):** Google SSO + SMTP **configured and tested** on all 3 portals (bowLink, ReDY, Flume): “Continue with Google” button live, test email sent OK. Server requirement: PHP **openssl** (and curl) extension enabled in Web Station. Previous version archived under `archive/portal-manual-guia-v2.0-2026-12-26.*`.

**What's new in v2.0:** clean `/securelogin/` URLs (no visible `.php`), email confirmation, “Continue with Google” (SSO), a `/privacy/` page, and email/Google settings in the admin panel.

Guía para administradores y clientes. / Guide for administrators and clients.

---

# PARTE 1 — ESPAÑOL

## 1. ¿Qué es el portal?

Cada sitio tiene su propio portal de clientes, con login por **email**:

| Sitio | Portal | Moneda | WhatsApp soporte |
|---|---|---|---|
| ReDY · Redes del Yaque | https://redesdelyaque.com/securelogin/ | RD$ (DOP) | 1-849-507-5446 |
| bowLink | https://bowlink.net/securelogin/ | $ (USD) | 1-917-216-4654 |
| Flume Dominicana | https://flumedominicana.com/securelogin/ | US$ (USD) | 1-849-507-5446 |

El sitio público sigue abierto para todo el mundo; **solo `/securelogin/` pide login**.
Desde el menú del sitio se entra con **“Portal clientes”** (ReDY/Flume) o
**“Client Login”** (bowLink).

**Qué puede hacer cada rol:**

- **Admin (Luis / equipo):** crear clientes por email, asignar plan, poner la
  factura mensual (monto, balance, vencimiento, estado), registrar pagos,
  ver historial, resetear contraseñas.
- **Cliente:** ver su plan, factura del mes, balance y fecha de vencimiento,
  imprimir/guardar su factura en PDF, enviar el comprobante de pago por
  WhatsApp y cambiar su contraseña.

> ⚠️ Cada portal es independiente: un cliente de ReDY no entra con esa misma
> cuenta a bowLink. Hay que crear la cuenta en cada portal donde tenga servicio.

## 2. Primera vez: crear la cuenta de administrador (setup)

Esto se hace **una sola vez por portal**, y solo lo hace el admin.

1. Entra a la dirección de setup del portal:
   - ReDY: `https://redesdelyaque.com/securelogin/setup`
   - bowLink: `https://bowlink.net/securelogin/setup`
   - Flume: `https://flumedominicana.com/securelogin/setup`
2. Escribe tu **nombre, email y contraseña** (mínimo **10 caracteres**).
   Usa una contraseña fuerte y guárdala en un gestor de contraseñas.
3. Al guardar, entras directo al panel de administración (`/securelogin/admin`).
4. **El setup se bloquea solo** en cuanto existe una cuenta: nadie más puede
   crear otro admin por esa página. Si alguien visita `/securelogin/setup` después,
   lo manda al login.

```
┌─────────────────────────────────────┐
│  Configuración admin · ReDY         │
│                                     │
│  Nombre      [ Luis Gonzalez     ]  │
│  Email       [ luis@...          ]  │
│  Contraseña  [ ••••••••••••      ]  │
│                                     │
│        [ Crear administrador ]      │
└─────────────────────────────────────┘
```

## 3. Panel de administración

Entra en `/securelogin/` con tu email de admin. En tu dashboard verás el
botón **“Panel de administración”**, o entra directo a `/securelogin/admin`.

El panel muestra la lista de clientes con: nombre, email, plan, mensualidad,
balance, vencimiento y estado de pago.

### 3.1 Crear un cliente (por email)

1. En **Admin → Crear cliente**, escribe:
   - **Nombre** del cliente.
   - **Email** — este será su usuario de login. Confírmalo bien con el cliente;
     si queda mal escrito, no podrá entrar.
   - **Contraseña inicial** (mínimo 10 caracteres) para compartirle. Dile que
     la cambie en su primer ingreso (Dashboard → Cambiar contraseña).
2. Guarda. El cliente ya puede entrar en `/securelogin/`.
3. Luego edita su facturación (sección 3.2) para asignarle plan y factura.

**Alternativa:** el cliente se registra solo en `/securelogin/register` con su
email y contraseña, y el admin después le asigna plan y factura. Hasta que el
admin le asigne plan, su dashboard muestra el plan como pendiente.

### 3.2 Planes y costos (selector de plan)

En **Admin → Editar facturación** del cliente, el selector de plan pone el
costo mensual **automáticamente**. El monto queda editable por si hay un
precio especial o descuento.

**ReDY · Redes del Yaque (RD$):**

| Plan | Velocidad | Mensualidad |
|---|---|---|
| Básico | 50/50 Mbps | RD$800 |
| Plus | 100/100 Mbps | RD$1,000 |
| Premium | 150/150 Mbps | RD$1,250 |

Router incluido, instalación gratis, sin contrato.

**bowLink (USD):**

| Plan | Para | Mensualidad |
|---|---|---|
| The Entrepreneur | menos de 12 usuarios/dispositivos | $800 |
| The Start-Up | menos de 20 usuarios/dispositivos | $1,400 |
| The Takeover | menos de 30 usuarios/dispositivos | $2,000 |

**Flume Dominicana:** sin planes fijos — el admin escribe el monto acordado
en US$ manualmente (servicios corporativos / a medida).

### 3.3 Poner la factura mensual

En **Admin → Editar facturación** se controla todo lo que ve el cliente:

| Campo | Qué significa |
|---|---|
| **Plan** | Selector de planes; auto-llena la mensualidad. |
| **Monto mensual** | Lo que cuesta el plan cada mes (editable). |
| **Balance** | Lo que el cliente debe **ahora**. Al inicio del mes, ponlo igual a la mensualidad (más cualquier atraso). |
| **Fecha de vencimiento** | Día límite de pago de esta factura. |
| **Estado de pago** | Pendiente / Pagado / Vencido / Pago parcial / Sin cargo. |
| **Notas visibles** | Mensaje que el cliente ve en su dashboard (ej. “Primer mes por adelantado”). |
| **Notas internas** | Solo las ve el admin (ej. “router serial…, torre B”). |
| **Activo/Inactivo** | Cliente inactivo no puede entrar al portal. |
| **Resetear contraseña** | Poner una contraseña nueva si el cliente la olvidó. |

**Rutina mensual recomendada (ej. día 1 de cada mes):**

1. Para cada cliente activo: balance = mensualidad (+ atraso si debe).
2. Fecha de vencimiento = día acordado (ej. día 5 o 10).
3. Estado = **Pendiente**.
4. Si pasa el vencimiento sin pagar: estado = **Vencido** y avísale por WhatsApp.

### 3.4 Registrar un pago

Cuando el cliente paga (transferencia BanReservas en ReDY, etc.) y manda el
comprobante por WhatsApp:

1. **Admin → Editar facturación** del cliente → **Registrar pago**.
2. Escribe **monto, fecha, método** (transferencia, efectivo…),
   **referencia** (número de confirmación) y una nota si hace falta.
3. Al guardar:
   - El **balance baja automáticamente** por el monto pagado.
   - Si el balance llega a 0 → estado **Pagado**.
   - Si pagó una parte → estado **Pago parcial**.
   - El pago queda en el **historial** del cliente (lo ve él y lo ves tú).

### 3.5 Factura imprimible (admin)

Desde el panel puedes abrir la factura de cualquier cliente
(`/securelogin/invoice?user_id=…`): número de factura, facturado a, fechas, plan,
mensualidad, balance, total a pagar, instrucciones de pago y pagos recientes.
Botón **Imprimir → Guardar como PDF** para enviarla por WhatsApp o email.

## 4. Guía para el cliente

### 4.1 Entrar (login)

1. Entra al sitio y toca **“Portal clientes”** / **“Client Login”**, o ve
   directo a la dirección `/securelogin/` de tu proveedor.
2. Escribe tu **email** (tu usuario) y tu **contraseña**.
3. Si es tu primera vez y el equipo te dio una contraseña inicial,
   **cámbiala** en Dashboard → Cambiar contraseña.

### 4.2 Registrarse (si aún no tienes cuenta)

1. En la pantalla de login toca **“Crear cuenta”** / entra a
   `/securelogin/register`.
2. Nombre, email y contraseña (mínimo 10 caracteres).
3. Entra a tu dashboard. Tu plan y factura aparecerán cuando el equipo los
   active; si dice “pendiente”, escríbenos por WhatsApp.

### 4.3 Tu dashboard

Ahí ves todo de un vistazo:

```
┌──────────────────┬──────────────────┬──────────────────┐
│  CUENTA          │  MI PLAN         │  CÓMO PAGAR      │
│  Nombre          │  Plan 100/100    │  Transferencia   │
│  Email           │  Mensual RD$1,000│  BanReservas     │
│  Miembro desde…  │  Balance RD$1,000│  [Enviar recibo  │
│                  │  Vence 05/01     │   por WhatsApp]  │
│                  │  Estado: Pendiente│                 │
└──────────────────┴──────────────────┴──────────────────┘
│  HISTORIAL DE PAGOS: fecha · monto · método · ref.     │
└─────────────────────────────────────────────────────────┘
```

- **Plan y mensualidad**, **balance** (lo que debes ahora), **vencimiento**
  y **estado** (Pendiente / Pagado / Vencido / Pago parcial).
- **Imprimir factura**: abre tu factura lista para imprimir o guardar en PDF.
- **Historial de pagos**: todos los pagos aplicados a tu cuenta.
- **Cambiar contraseña** y botón de **soporte por WhatsApp**.

### 4.4 Pagar y enviar el comprobante

1. Revisa tu balance y vencimiento en el dashboard.
2. Paga según las instrucciones de tu portal:
   - **ReDY:** transferencia a la cuenta BanReservas (confirma los datos de la
     cuenta por WhatsApp antes de transferir).
   - **bowLink / Flume:** transferencia/Zelle según tu contrato, o pide los
     datos por WhatsApp.
3. Toca **“Enviar comprobante por WhatsApp”** en el dashboard: se abre
   WhatsApp con un mensaje ya escrito con tu email y monto. Adjunta la foto o
   captura de tu comprobante y envíalo.
4. Cuando el equipo lo aplique, tu balance bajará y el pago aparecerá en tu
   historial. Si no se refleja en 1 día laborable, escríbenos.

### 3.6 Confirmación de email y ajustes de correo (admin)

Al crear una cuenta (registro propio, creada por el admin o con Google) el
portal envía un **email de bienvenida**; las cuentas con email/contraseña
reciben además un **enlace de confirmación** (`/securelogin/verify?token=…`,
válido **48 horas**; el token se guarda solo como hash SHA-256). Sin confirmar
igual se puede entrar, pero el dashboard muestra un aviso con botón
**Reenviar email de confirmación** (máx. 1 por minuto). Al confirmar llega el
email de bienvenida. El admin también puede marcar **“Email verificado”** a
mano en Admin → Editar facturación.

**Configurar el correo (una vez por portal):** Admin → **Email & Google
settings** (`/securelogin/settings`):

- Google Workspace: host `smtp.gmail.com`, puerto `587`, cifrado `STARTTLS`,
  usuario y remitente = el buzón completo (ej. `luis@bowlink.net`).
- Se usa una **app password**, nunca la contraseña normal del buzón:
  myaccount.google.com → Seguridad → Verificación en 2 pasos (debe estar
  activada) → Contraseñas de aplicación → crear una (ej. “Portal SMTP”) y
  pegarla en Settings. Los espacios se quitan solos.
- La configuración se guarda solo en el servidor (`portal/data/mail-config.json`);
  la app password **nunca se muestra de vuelta** (dejarla en blanco = conservar
  la guardada). Nunca pegues secretos en chat ni en código.
- Botón **“Send test email to me”** para verificar. Si el SMTP no está
  configurado o falla, no se envía correo y solo se registra metadato
  (destinatario/asunto/estado, sin enlaces ni tokens) en `portal/data/mail.log`.
- **Estado 26 dic 2026:** SMTP configurado en los 3 portales (`smtp.gmail.com:587` STARTTLS, app password “bowLink Portals”, usuario `luis@bowlink.net`) y email de prueba enviado OK. Si el test dice **“STARTTLS failed”** o `Unable to find the socket transport "ssl"`, falta la extensión PHP **openssl**: DSM → Web Station → Script Language Settings → PHP → Default Profile (PHP 8.0) → Extensions → marcar **openssl** y **curl** → guardar. Sin openssl también falla el callback de Google.

### 3.7 Entrar con Google — SSO (admin)

El botón **“Continue with Google”** aparece en login/registro solo cuando está
configurado. Flujo OAuth2: `/securelogin/google` → Google →
`/securelogin/google/callback`. La cuenta se crea o se **vincula por email
verificado de Google** (si ya existía cuenta con contraseña y el mismo email,
se vincula, no se duplica; entrar con Google marca el email como verificado).

1. console.cloud.google.com → crear/elegir proyecto (ya existe
   **bowlink-portals**, app **bowLink Portals**, publicada en producción).
2. OAuth consent screen: External, nombre de la app, email de soporte;
   scopes `openid`, `email`, `profile`. Para publicar Google exige homepage
   (`https://bowlink.net`) y política de privacidad
   (`https://bowlink.net/privacy/`); dominios autorizados: `bowlink.net`,
   `redesdelyaque.com`, `flumedominicana.com`.
3. Credentials → OAuth client ID → **Web application**. Redirect URIs (un
   mismo cliente sirve para los 3 sitios):
   - `https://bowlink.net/securelogin/google/callback`
   - `https://redesdelyaque.com/securelogin/google/callback`
   - `https://flumedominicana.com/securelogin/google/callback`
4. Copiar **Client ID + Client Secret** en `/securelogin/settings` de cada
   sitio y activarlo. Se guarda solo en el servidor
   (`portal/data/google-config.json`, el secreto nunca se muestra de vuelta).
   Ojo: el secreto solo se ve al crearlo; si se pierde, genera uno nuevo en
   Google Cloud y desactiva/borra el viejo. Fallos se registran (solo estado)
   en `portal/data/google.log`.
5. **Estado 26 dic 2026:** SSO configurado y activo en los 3 portales con un solo cliente OAuth (secretos viejos borrados, solo queda el vigente). Botón verificado en login. Requiere PHP **openssl+curl** activados (ver 3.6).

## 4.5 Confirmar tu email y entrar con Google (cliente)

- **Confirmación:** al registrarte te llega un email con un enlace; tócalo y
  confirma en la página que se abre (válido 48 horas). Si no llega, entra a tu
  dashboard y toca **Reenviar email de confirmación**; revisa spam/promociones.
- **Google:** si ves el botón **“Continue with Google”**, puedes entrar con tu
  cuenta de Google sin contraseña del portal. Usa el mismo email de tu cuenta
  para que se vincule automáticamente.
- **Privacidad:** cada sitio tiene su política en `/privacy/`
  (ej. `https://bowlink.net/privacy/`), enlazada en el pie de página.

## 5. Preguntas frecuentes (FAQ)

**No me llegó el email de confirmación.**
Revisa spam/promociones. Entra a tu dashboard y toca **Reenviar email de
confirmación** (el enlace vence en 48 horas). Si sigue sin llegar, avísanos
por WhatsApp; el admin puede marcar tu email como verificado.

**¿Puedo entrar con Google?**
Sí, con el botón **“Continue with Google”** en el login, usando el mismo
email de tu cuenta. Si tu cuenta se creó con contraseña, se vincula sola.

**Olvidé mi contraseña. ¿Qué hago?**
Todavía no hay reseteo por email para clientes. Escríbenos por WhatsApp (botón de soporte en
el login/dashboard) y el admin te pone una contraseña nueva; cámbiala al entrar.
(Admin que olvidó la suya: enlace de reseteo de un solo uso generado por el
técnico; ojo — al desplegar, el `.htaccess` debe **reemplazarse de verdad**
(borrar el viejo o verificar tamaño/fecha), porque la extracción en File
Station puede dejar el anterior y la ruta nueva da 404.)

**Mi email quedó mal escrito / cambié de email.**
El email es tu usuario. El admin debe crear la cuenta con el email correcto
(o corregirla); tus pagos se pasan a la cuenta nueva.

**Me registré pero no veo mi plan ni factura.**
Falta que el admin te asigne plan y factura. Avísanos por WhatsApp con tu email.

**Pagué y el balance sigue igual.**
El pago se aplica cuando el equipo registra tu comprobante. Envía el recibo
por el botón de WhatsApp del dashboard y espera la confirmación.

**¿Puedo pagar parte de la factura?**
Sí; el admin registra el pago parcial y el balance baja. El estado dirá
“Pago parcial” hasta completar.

**¿La factura sirve como comprobante?**
Es una factura imprimible con número, fechas y detalle; guárdala en PDF con
Imprimir → Guardar como PDF. Para comprobante fiscal, pídelo por WhatsApp.

**¿Por qué me saca del portal?**
Por seguridad la sesión se cierra tras un tiempo sin uso o al cerrar el
navegador. Vuelve a entrar con tu email y contraseña.

**Intenté entrar muchas veces y no me deja.**
Hay un límite de intentos de login (protección anti-ataques). Espera unos
minutos y verifica email/contraseña; si sigue, pide reseteo por WhatsApp.

## 6. Seguridad y buenas prácticas

- **Contraseñas:** mínimo 10 caracteres; nunca compartas la tuya. El equipo
  jamás te pedirá tu contraseña por WhatsApp, email o teléfono.
- Las contraseñas se guardan **encriptadas (hash)**, nunca en texto plano.
  Ni el admin puede ver tu contraseña; solo puede resetearla.
- Formularios protegidos contra CSRF; cookie de sesión HttpOnly + SameSite,
  segura sobre HTTPS; límite de intentos de login.
- El portal no aparece en Google (noindex) y la base de datos no es accesible
  desde la web.
- **Admin:** usa una contraseña única y fuerte por portal, no la repitas en
  otros sitios. Revisa clientes inactivos y desactívalos.
- **Datos de pago:** confirma siempre los datos de la cuenta por el WhatsApp
  oficial antes de transferir. Desconfía de cuentas “nuevas” que lleguen por
  otros canales.
- **Secretos (SMTP/Google):** viven solo en `portal/data/` en el servidor,
  nunca en código, chat ni GitHub. Al actualizar el sitio, el zip no trae
  datos: Paste-Overwrite conserva la base y los ajustes.
- **Respaldos:** la base de datos vive en `portal/data/` en el NAS y entra en
  el backup diario. Nunca borres esa carpeta al actualizar el sitio.

## 7. Contacto

- **ReDY · Redes del Yaque:** WhatsApp 1-849-507-5446 ·
  soporte@redesdelyaque.com · redesdelyaque.com
- **Flume Dominicana:** WhatsApp 1-849-507-5446 · luis@flumedominicana.com ·
  flumedominicana.com
- **bowLink:** WhatsApp 1-917-216-4654 · luis@bowlink.net · bowlink.net

---

# PART 2 — ENGLISH

## 1. What is the portal?

Each website has its own client portal, with **email login**:

| Site | Portal | Currency | WhatsApp support |
|---|---|---|---|
| ReDY · Redes del Yaque | https://redesdelyaque.com/securelogin/ | RD$ (DOP) | 1-849-507-5446 |
| bowLink | https://bowlink.net/securelogin/ | $ (USD) | 1-917-216-4654 |
| Flume Dominicana | https://flumedominicana.com/securelogin/ | US$ (USD) | 1-849-507-5446 |

The public website stays open to everyone; **only `/securelogin/` requires login**.
Enter from the site menu via **“Client Login”** (bowLink) or
**“Portal clientes”** (ReDY/Flume).

**What each role can do:**

- **Admin (Luis / team):** create clients by email, assign a plan, set the
  monthly bill (amount, balance, due date, status), record payments, view
  history, reset passwords.
- **Client:** see their plan, monthly bill, balance and due date, print/save
  their invoice as PDF, send the payment receipt via WhatsApp, and change
  their password.

> ⚠️ Each portal is independent: a ReDY account does not log into bowLink.
> Create the account in each portal where the client has service.

## 2. First time: create the administrator account (setup)

Done **once per portal**, by the admin only.

1. Go to the portal setup address:
   - ReDY: `https://redesdelyaque.com/securelogin/setup`
   - bowLink: `https://bowlink.net/securelogin/setup`
   - Flume: `https://flumedominicana.com/securelogin/setup`
2. Enter your **name, email and password** (minimum **10 characters**).
   Use a strong password and store it in a password manager.
3. On save you land in the admin panel (`/securelogin/admin`).
4. **Setup locks itself** as soon as any account exists: nobody can create a
   second admin from that page. Later visits to `/securelogin/setup` go to login.

## 3. Admin panel

Log in at `/securelogin/` with your admin email. Your dashboard shows an
**“Admin panel”** button, or go straight to `/securelogin/admin`.

The panel lists clients with name, email, plan, monthly amount, balance,
due date and payment status.

### 3.1 Create a client (by email)

1. In **Admin → Create client**, enter:
   - **Client name.**
   - **Email** — this becomes their login username. Double-check spelling
     with the client; a typo means they can't log in.
   - **Initial password** (min. 10 characters) to share with them. Ask them
     to change it on first login (Dashboard → Change password).
2. Save. The client can now log in at `/securelogin/`.
3. Then edit their billing (section 3.2) to assign plan and bill.

**Alternative:** clients can self-register at `/securelogin/register` with
their email and password; the admin then assigns plan/billing. Until then
their dashboard shows the plan as pending.

### 3.2 Plans and costs (plan selector)

In **Admin → Edit billing**, the plan selector fills the monthly cost
**automatically**. The amount stays editable for special pricing/discounts.

**ReDY · Redes del Yaque (RD$):**

| Plan | Speed | Monthly |
|---|---|---|
| Basic | 50/50 Mbps | RD$800 |
| Plus | 100/100 Mbps | RD$1,000 |
| Premium | 150/150 Mbps | RD$1,250 |

Router included, free installation, no contract.

**bowLink (USD):**

| Plan | For | Monthly |
|---|---|---|
| The Entrepreneur | under 12 users/devices | $800 |
| The Start-Up | under 20 users/devices | $1,400 |
| The Takeover | under 30 users/devices | $2,000 |

**Flume Dominicana:** no fixed plans — the admin types the agreed US$ amount
manually (corporate / custom services).

### 3.3 Set the monthly bill

**Admin → Edit billing** controls everything the client sees:

| Field | Meaning |
|---|---|
| **Plan** | Plan selector; auto-fills the monthly amount. |
| **Monthly amount** | What the plan costs each month (editable). |
| **Balance** | What the client owes **right now**. At month start, set it to the monthly amount (plus any arrears). |
| **Due date** | Payment deadline for this bill. |
| **Payment status** | Pending / Paid / Overdue / Partially paid / No charge. |
| **Client-visible notes** | Message shown on the client's dashboard (e.g. “First month in advance”). |
| **Internal notes** | Admin only (e.g. “router serial…, Tower B”). |
| **Active/Inactive** | Inactive clients cannot log in. |
| **Reset password** | Set a new password if the client forgot theirs. |

**Recommended monthly routine (e.g. on the 1st):**

1. For each active client: balance = monthly amount (+ arrears if any).
2. Due date = agreed day (e.g. the 5th or 10th).
3. Status = **Pending**.
4. Past due without payment: status = **Overdue** and message them on WhatsApp.

### 3.4 Record a payment

When the client pays (BanReservas transfer for ReDY, etc.) and sends the
receipt on WhatsApp:

1. **Admin → Edit billing** for the client → **Record payment**.
2. Enter **amount, date, method** (transfer, cash…), **reference**
   (confirmation number) and a note if needed.
3. On save:
   - The **balance drops automatically** by the amount paid.
   - Balance reaches 0 → status **Paid**.
   - Partial payment → status **Partially paid**.
   - The payment appears in the client's **history** (visible to both).

### 3.5 Printable invoice (admin)

From the panel you can open any client's invoice (`/securelogin/invoice?user_id=…`):
invoice number, billed to, dates, plan, monthly amount, balance, total due,
pay instructions and recent payments. **Print → Save as PDF** to send it by
WhatsApp or email.

## 4. Client guide

### 4.1 Log in

1. Open the website and tap **“Client Login”** / **“Portal clientes”**, or go
   straight to your provider's `/securelogin/` address.
2. Enter your **email** (your username) and **password**.
3. First time with a team-issued initial password? **Change it** under
   Dashboard → Change password.

### 4.2 Register (no account yet)

1. On the login screen tap **“Create account”** / go to `/securelogin/register`.
2. Name, email and password (minimum 10 characters).
3. Open your dashboard. Plan and bill appear once the team activates them;
   if it says “pending”, message us on WhatsApp.

### 4.3 Your dashboard

Everything at a glance: **account** (name, email, member since), **plan and
monthly amount**, **balance** (what you owe now), **due date** and **status**
(Pending / Paid / Overdue / Partially paid), **print invoice**, **payment
history**, **change password**, and a **WhatsApp support** button.

### 4.4 Pay and send your receipt

1. Check your balance and due date on the dashboard.
2. Pay following your portal's instructions:
   - **ReDY:** transfer to the BanReservas account (confirm account details
     on WhatsApp before transferring).
   - **bowLink / Flume:** bank transfer/Zelle per your agreement, or ask for
     payment details on WhatsApp.
3. Tap **“Send receipt on WhatsApp”** on the dashboard: WhatsApp opens with a
   pre-written message including your email and amount. Attach a photo or
   screenshot of your receipt and send it.
4. Once the team applies it, your balance drops and the payment shows in
   your history. Not reflected within 1 business day? Message us.

### 3.6 Email confirmation and mail settings (admin)

New accounts (self-registered, admin-created, or Google) get a **welcome
email**; email/password accounts also get a **confirmation link**
(`/securelogin/verify?token=...`, valid **48 hours**; only a SHA-256 hash of
the token is stored). Unverified users can still sign in but see a banner with
**Resend verification email** (max 1/minute). Confirming sends the welcome
email. The admin can also tick **“Email verified”** manually in
Admin → Edit billing.

**Configure mail (once per portal):** Admin → **Email & Google settings**
(`/securelogin/settings`):

- Google Workspace: host `smtp.gmail.com`, port `587`, encryption `STARTTLS`,
  username and From = the full mailbox (e.g. `luis@bowlink.net`).
- Use an **app password**, never the normal mailbox password:
  myaccount.google.com → Security → 2-Step Verification (must be ON) →
  App passwords → create one (e.g. “Portal SMTP”) and paste it in Settings.
  Spaces are stripped automatically.
- Settings live only on the server (`portal/data/mail-config.json`); the app
  password is **never shown back** (blank = keep the saved one). Never paste
  secrets in chat or code.
- Use **“Send test email to me”** to verify. If SMTP is unconfigured or
  fails, no mail is sent and only metadata (to/subject/status, no links or
  tokens) is logged to `portal/data/mail.log`.
- **Status Dec 26, 2026:** SMTP configured on all 3 portals (`smtp.gmail.com:587` STARTTLS, app password “bowLink Portals”, user `luis@bowlink.net`) and test email sent OK. If the test says **“STARTTLS failed”** or `Unable to find the socket transport "ssl"`, the PHP **openssl** extension is missing: DSM → Web Station → Script Language Settings → PHP → Default Profile (PHP 8.0) → Extensions → check **openssl** and **curl** → save. Without openssl the Google callback fails too.

### 3.7 Sign in with Google — SSO (admin)

The **“Continue with Google”** button appears on login/register only when
configured. OAuth2 flow: `/securelogin/google` → Google →
`/securelogin/google/callback`. Accounts are created or **linked by verified
Google email** (an existing password account with the same email is linked,
not duplicated; Google sign-in marks the email verified).

1. console.cloud.google.com → create/select a project (project
   **bowlink-portals**, app **bowLink Portals**, already published to
   production).
2. OAuth consent screen: External, app name, support email; scopes `openid`,
   `email`, `profile`. Publishing requires a homepage
   (`https://bowlink.net`) and privacy policy
   (`https://bowlink.net/privacy/`); authorized domains: `bowlink.net`,
   `redesdelyaque.com`, `flumedominicana.com`.
3. Credentials → OAuth client ID → **Web application**. Redirect URIs (one
   client can serve all three sites):
   - `https://bowlink.net/securelogin/google/callback`
   - `https://redesdelyaque.com/securelogin/google/callback`
   - `https://flumedominicana.com/securelogin/google/callback`
4. Copy the **Client ID + Client Secret** into `/securelogin/settings` on
   each site and enable it. Stored server-only
   (`portal/data/google-config.json`, secret never shown back). Note: the
   secret is only visible when created; if lost, generate a new one in
   Google Cloud and disable/delete the old. Failures log status only to
   `portal/data/google.log`.
5. **Status Dec 26, 2026:** SSO configured and enabled on all 3 portals with one OAuth client (old secrets deleted, only the current one remains). Button verified on login. Requires PHP **openssl+curl** enabled (see 3.6).

## 4.5 Confirm your email and sign in with Google (client)

- **Confirmation:** registering sends you an email with a link; open it and
  confirm on the page that loads (valid 48 hours). If it doesn't arrive, sign
  in and tap **Resend verification email** on your dashboard; check spam.
- **Google:** if you see **“Continue with Google”**, you can sign in with
  your Google account and no portal password. Use the same email as your
  account so it links automatically.
- **Privacy:** each site publishes its policy at `/privacy/`
  (e.g. `https://bowlink.net/privacy/`), linked in the footer.

## 5. FAQ

**My confirmation email never arrived.**
Check spam/promotions. Sign in and tap **Resend verification email** on your
dashboard (links expire after 48 hours). Still nothing? Message us on
WhatsApp; the admin can mark your email verified.

**Can I sign in with Google?**
Yes — **“Continue with Google”** on the login screen, using the same email
as your account. A password account with that email links automatically.

**I forgot my password. What do I do?**
There's no email reset for clients yet. Message us on WhatsApp (support button on the
login/dashboard) and the admin sets a new password; change it after logging in.
(Admin forgot theirs: one-time reset link generated by the technician; note —
on deploy the `.htaccess` must **actually be replaced** (delete the old one
or verify size/timestamp), since File Station extraction can leave the old
file and the new route 404s.)

**My email was misspelled / I changed email.**
Your email is your username. The admin creates the account with the correct
email and moves your payments over.

**I registered but see no plan or bill.**
The admin still needs to assign your plan and bill. Send us your email on WhatsApp.

**I paid but my balance didn't change.**
Payments are applied when the team records your receipt. Send it with the
dashboard WhatsApp button and wait for confirmation.

**Can I pay part of the bill?**
Yes; the admin records the partial payment and the balance drops. Status
shows “Partially paid” until it's complete.

**Is the invoice an official receipt?**
It's a printable invoice with number, dates and detail; save it as PDF via
Print → Save as PDF. For a fiscal receipt, ask on WhatsApp.

**Why did the portal log me out?**
For security, sessions end after inactivity or when the browser closes.
Just log in again with your email and password.

**Too many login attempts — I'm locked out.**
There's a login attempt limit (anti-attack protection). Wait a few minutes,
double-check email/password; if it persists, request a reset on WhatsApp.

## 6. Security and best practices

- **Passwords:** minimum 10 characters; never share yours. The team will
  never ask for your password by WhatsApp, email or phone.
- Passwords are stored **hashed**, never in plain text. Not even the admin
  can see your password — only reset it.
- CSRF-protected forms; HttpOnly + SameSite session cookie, Secure over
  HTTPS; login attempt throttling.
- The portal is excluded from Google (noindex) and the database is not
  web-accessible.
- **Admin:** use a unique, strong password per portal; don't reuse it
  elsewhere. Review and deactivate inactive clients.
- **Payment details:** always confirm account details through the official
  WhatsApp before transferring. Distrust “new account” messages from other
  channels.
- **Secrets (SMTP/Google):** server-only under `portal/data/`, never in code,
  chat, or GitHub. Deploy zips ship no data, so Paste-Overwrite preserves the
  database and settings.
- **Backups:** the database lives in `portal/data/` on the NAS and is part of
  the daily backup. Never delete that folder when updating the site.

## 7. Contact

- **ReDY · Redes del Yaque:** WhatsApp 1-849-507-5446 ·
  soporte@redesdelyaque.com · redesdelyaque.com
- **Flume Dominicana:** WhatsApp 1-849-507-5446 · luis@flumedominicana.com ·
  flumedominicana.com
- **bowLink:** WhatsApp 1-917-216-4654 · luis@bowlink.net · bowlink.net

---

*Manual v2.1 — ReDY · Redes del Yaque, una empresa de Flume Dominicana S.R.L. ·
bowLink IT Consulting. Always without harm — build with Art and Purpose. ✌️*
