'use strict';
document.querySelectorAll('form[data-confirma]').forEach(f =>
  f.addEventListener('submit', ev => { if (!confirm(f.dataset.confirma)) ev.preventDefault(); }));

const corpo = document.querySelector('#elementos tbody');
if (corpo) {
  let proximo = corpo.rows.length;
  const somar = () => {
    const valores = [...corpo.querySelectorAll('[name$="[fracao]"]')].map(i => i.value.trim()).filter(Boolean);
    const soma = valores.reduce((s, v) => s + Number(v.replace(',', '.')), 0);
    document.querySelector('#soma').textContent =
      !valores.length ? '' : Number.isNaN(soma) ? 'Há um valor que não é número' : 'Soma: ' + soma.toLocaleString('pt-BR', { maximumFractionDigits: 3 }) + '%';
  };
  document.querySelector('#adicionar').addEventListener('click', () => {
    const nova = corpo.rows[0].cloneNode(true);
    nova.querySelectorAll('[name]').forEach(c => {
      c.name = c.name.replace(/^el\[\d+\]/, `el[${proximo}]`);
      if (c.tagName === 'SELECT') c.selectedIndex = 0; else c.value = '';
    });
    proximo++;
    corpo.append(nova);
    nova.querySelector('input').focus();
  });
  corpo.addEventListener('click', ev => {
    if (ev.target.closest('[data-remover]') && corpo.rows.length > 1) { ev.target.closest('tr').remove(); somar(); }
  });
  corpo.addEventListener('input', somar);
  somar();
}

// Mostra só os campos que o tipo de erro escolhido usa.
document.querySelectorAll('[data-erro]').forEach(s => {
  const campo = n => document.querySelector(`[name="${s.dataset.erro}_${n}"]`).closest('label');
  const ajustar = () => {
    campo('valor').hidden = !['medido', 'faixa', 'acima_de', 'abaixo_de'].includes(s.value);
    campo('max').hidden = s.value !== 'faixa';
  };
  s.addEventListener('change', ajustar);
  ajustar();
});
