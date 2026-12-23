(function () {
  'use strict';

  const todos = (selector, raiz = document) => [...raiz.querySelectorAll(selector)];

  // ---------- Importes con puntos de miles mientras se escribe ----------
  todos('input[data-pesos]').forEach((campo) => {
    campo.addEventListener('input', () => {
      const cifras = campo.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '').slice(0, 9);
      const desdeElFinal = campo.value.length - campo.selectionStart;
      campo.value = cifras.replace(/\B(?=(\d{3})+$)/g, '.');
      const posicion = Math.max(0, campo.value.length - desdeElFinal);
      campo.setSelectionRange(posicion, posicion);
    });
    campo.addEventListener('focus', () => campo.select());
  });

  // ---------- Datos del cliente nuevo, solo si no se eligió uno existente ----------
  todos('[data-si-vacio]').forEach((bloque) => {
    const lista = document.getElementById(bloque.dataset.siVacio);
    const actualizar = () => {
      bloque.hidden = lista.value !== '';
      bloque.style.display = bloque.hidden ? 'none' : '';
      todos('input', bloque).forEach((campo) => { campo.disabled = bloque.hidden; });
    };
    lista.addEventListener('change', actualizar);
    actualizar();
  });

  // ---------- Formularios ----------
  const CLAVE = 'posicion:' + location.pathname;

  function recordarPosicion() {
    try { sessionStorage.setItem(CLAVE, String(window.scrollY)); } catch { /* sin almacenamiento */ }
  }

  try {
    const guardada = sessionStorage.getItem(CLAVE);
    if (guardada !== null) {
      sessionStorage.removeItem(CLAVE);
      window.scrollTo(0, Number(guardada));
    }
  } catch { /* sin almacenamiento */ }

  const dialogo = document.getElementById('confirmar');

  document.addEventListener('submit', (evento) => {
    const formulario = evento.target;

    if (formulario.dataset.confirmar && !formulario.dataset.confirmado) {
      evento.preventDefault();
      evento.stopImmediatePropagation();
      const [si, no] = todos('button', dialogo);
      dialogo.querySelector('p').textContent = formulario.dataset.confirmar;
      si.textContent = formulario.dataset.accion || 'Confirmar';
      no.onclick = () => dialogo.close();
      si.onclick = () => {
        dialogo.close();
        formulario.dataset.confirmado = '1';
        formulario.requestSubmit();
      };
      dialogo.showModal();
      no.focus();
      return;
    }

    if (formulario.dataset.enviado) { // Evita cargar dos veces un pago con doble clic
      evento.preventDefault();
      evento.stopImmediatePropagation();
      return;
    }
    if (formulario.method === 'post') formulario.dataset.enviado = '1';
    if ('mantener' in formulario.dataset) recordarPosicion();
  }, true);

  // Al volver con el botón Atrás, los formularios tienen que poder enviarse otra vez
  window.addEventListener('pageshow', () => todos('form').forEach((f) => { delete f.dataset.enviado; delete f.dataset.confirmado; }));

  todos('[data-enviar]').forEach((campo) => campo.addEventListener('change', () => campo.form.requestSubmit()));

  // ---------- Mesas: arrastrar, o tocar a la persona y después la mesa ----------
  const salon = document.getElementById('salon');
  const mover = document.getElementById('mover');
  if (!salon || !mover) return;

  let elegido = null;

  function sentar(invitado, mesa) {
    mover.action = mover.dataset.ruta.replace(/0$/, invitado);
    mover.elements.mesa_id.value = mesa;
    mover.requestSubmit();
  }

  function elegir(persona) {
    const mismo = elegido === persona;
    todos('.persona', salon).forEach((otra) => otra.setAttribute('aria-pressed', 'false'));
    elegido = mismo ? null : persona;
    if (elegido) elegido.setAttribute('aria-pressed', 'true');
    salon.classList.toggle('eligiendo', elegido !== null);
    salon.classList.toggle('sentado', elegido !== null && !elegido.closest('.sin-mesa'));
  }

  todos('.persona[draggable=true]', salon).forEach((persona) => {
    persona.addEventListener('click', () => elegir(persona));
    persona.addEventListener('dragstart', (evento) => {
      evento.dataTransfer.setData('text/plain', persona.dataset.invitado);
      evento.dataTransfer.effectAllowed = 'move';
    });
  });

  todos('[data-sentar]', salon).forEach((boton) => boton.addEventListener('click', () => {
    if (elegido) sentar(elegido.dataset.invitado, boton.dataset.sentar);
  }));

  todos('[data-mesa]', salon).forEach((zona) => {
    const admite = () => zona.dataset.mesa === '' || zona.dataset.libre === '1';
    zona.addEventListener('dragover', (evento) => {
      if (!admite()) return;
      evento.preventDefault();
      zona.classList.add('destino');
    });
    zona.addEventListener('dragleave', (evento) => {
      if (!zona.contains(evento.relatedTarget)) zona.classList.remove('destino');
    });
    zona.addEventListener('drop', (evento) => {
      evento.preventDefault();
      zona.classList.remove('destino');
      const invitado = evento.dataTransfer.getData('text/plain');
      if (/^\d+$/.test(invitado)) sentar(invitado, zona.dataset.mesa);
    });
  });
})();
