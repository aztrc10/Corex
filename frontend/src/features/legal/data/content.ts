export interface LegalSection {
  title: string;
  paragraphs?: readonly string[];
  items?: readonly string[];
}

export interface LegalDocument {
  title: string;
  summary: string;
  /** ISO date of the last change; rendered in Spanish on the page. */
  updated: string;
  sections: readonly LegalSection[];
}

// Written from what the product actually does (see backend migrations, Notifications and the
// frontend storage service). Change the text together with the behaviour it describes.
export const privacyPolicy: LegalDocument = {
  title: 'Aviso de privacidad',
  summary:
    'Qué datos guarda Corex, para qué los usa y qué puedes hacer con ellos. Sin letra pequeña.',
  updated: '2026-09-28',
  sections: [
    {
      title: 'Qué datos guardamos',
      items: [
        'Tu cuenta: nombre, nombre de usuario, correo y contraseña. La contraseña se guarda con hash; nadie puede leerla, tampoco nosotros.',
        'Tu práctica: cada intento que registras (problema, patrón, resultado y, si lo indicas, cuánto tardaste) y el estado de memoria que FSRS calcula para cada patrón. Si el problema no está en el catálogo, guardamos el nombre que le diste y, si pegaste un link de LeetCode, Codeforces, AtCoder o CSES, qué problema es (no el link tal como lo pegaste).',
        'Tu actividad: la fecha de tu último inicio de sesión.',
      ],
    },
    {
      title: 'Para qué los usamos',
      paragraphs: [
        'Solo para darte el servicio: iniciar tu sesión, programar tus repasos y mostrarte tu progreso.',
        'Cuando varios usuarios reportan el mismo problema de fuera del catálogo, el administrador ve cuántos lo reportaron y bajo qué patrones, sin saber quiénes, para decidir si lo agrega al catálogo. Si lo agrega, tus intentos sobre ese problema pasan a apuntar a él.',
        'No vendemos tus datos ni los compartimos con anunciantes. Corex no usa herramientas de analítica ni de publicidad.',
      ],
    },
    {
      title: 'Los correos que te enviamos',
      paragraphs: [
        'Solo correos necesarios para tu cuenta: confirmar tu dirección, restablecer tu contraseña, avisarte cuando tu contraseña cambia y avisarte si alguien intenta registrarse con tu correo.',
        'No enviamos boletines ni publicidad. Nunca te pediremos tu contraseña por correo: si recibes un mensaje así, no es nuestro.',
      ],
    },
    {
      title: 'Lo que se guarda en tu navegador',
      paragraphs: [
        'Tu sesión y tu tema (claro u oscuro) se guardan en el almacenamiento local de tu navegador. No usamos cookies de seguimiento.',
        'Tu sesión caduca a las 8 horas, o a los 7 días si eliges mantenerla abierta. Cerrar sesión la elimina.',
      ],
    },
    {
      title: 'Tus decisiones',
      paragraphs: [
        'Puedes ver tu cuenta y cambiar tu contraseña desde la sección Cuenta.',
        'Si quieres borrar tu cuenta y todo tu historial de práctica, podrás pedirlo por el canal de contacto que publicaremos en esta página. Al borrarla se eliminan también tus intentos y tu progreso.',
      ],
    },
    {
      title: 'Cambios en este aviso',
      paragraphs: ['Si cambiamos algo, actualizaremos la fecha de arriba.'],
    },
  ],
};

export const termsOfUse: LegalDocument = {
  title: 'Términos de uso',
  summary: 'Las reglas básicas para usar Corex. Son pocas y cortas.',
  updated: '2026-09-28',
  sections: [
    {
      title: 'El servicio',
      paragraphs: [
        'Corex te ayuda a organizar tu práctica de algoritmos y a programar repasos por patrón. Resuelves los problemas donde prefieras; Corex no ejecuta código ni evalúa soluciones.',
      ],
    },
    {
      title: 'Tu cuenta',
      items: [
        'Usa un correo que sea tuyo: lo necesitas para confirmar la cuenta y recuperar la contraseña.',
        'Cuida tu contraseña y no compartas tu cuenta. Eres responsable de lo que se haga con ella.',
      ],
    },
    {
      title: 'Uso aceptable',
      paragraphs: [
        'No intentes entrar en cuentas ajenas, saturar el servicio ni usarlo para algo ilegal. Podemos desactivar las cuentas que lo hagan.',
      ],
    },
    {
      title: 'Las estimaciones de FSRS',
      paragraphs: [
        'Las fechas de repaso y la retención son estimaciones del algoritmo FSRS a partir de lo que registras. Son una guía para tu práctica, no una garantía de que recordarás un patrón.',
      ],
    },
    {
      title: 'Propiedad intelectual',
      paragraphs: [
        'El software, el diseño, la marca Corex y sus contenidos propios están protegidos por derechos de propiedad intelectual. No se permite copiarlos, redistribuirlos ni explotarlos sin permiso previo por escrito.',
        'El algoritmo FSRS es de código abierto y pertenece a sus autores. Los registros de tu práctica son tuyos.',
      ],
    },
    {
      title: 'Marcas de terceros',
      paragraphs: [
        'Corex no está afiliado a LeetCode ni a otras plataformas de práctica. Sus nombres pertenecen a sus titulares y aquí solo sirven como referencia.',
      ],
    },
    {
      title: 'Disponibilidad y cambios',
      paragraphs: [
        'Corex se ofrece tal como está y puede cambiar o tener interrupciones. Si cambiamos estos términos, actualizaremos la fecha de arriba.',
      ],
    },
  ],
};
