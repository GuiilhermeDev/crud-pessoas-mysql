import { somenteDigitos } from './cpf.js';

/**
 * Formatação de exibição (e máscaras de digitação) dos campos novos.
 * A API guarda só dígitos / datas ISO; a formatação é coisa da tela.
 */

/** (11) 98765-4321 para celular, (11) 3456-7890 para fixo. */
export function formatarTelefone(valor) {
  const digitos = somenteDigitos(valor).slice(0, 11);

  if (digitos.length <= 2) {
    return digitos.length === 0 ? '' : `(${digitos}`;
  }

  const ddd = digitos.slice(0, 2);
  const numero = digitos.slice(2);
  const corte = digitos.length === 11 ? 5 : 4;

  if (numero.length <= corte) {
    return `(${ddd}) ${numero}`;
  }

  return `(${ddd}) ${numero.slice(0, corte)}-${numero.slice(corte)}`;
}

/** 01310100 → 01310-100 */
export function formatarCep(valor) {
  const digitos = somenteDigitos(valor).slice(0, 8);

  return digitos.length > 5 ? `${digitos.slice(0, 5)}-${digitos.slice(5)}` : digitos;
}

/** 1990-05-20 → 20/05/1990 (sem passar por Date, para não sofrer com fuso). */
export function formatarData(iso) {
  const partes = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso ?? ''));

  return partes ? `${partes[3]}/${partes[2]}/${partes[1]}` : String(iso ?? '');
}

/** Data de hoje no fuso do navegador, em ISO (AAAA-MM-DD). */
export function hojeIso(agora = new Date()) {
  const mes = String(agora.getMonth() + 1).padStart(2, '0');
  const dia = String(agora.getDate()).padStart(2, '0');

  return `${agora.getFullYear()}-${mes}-${dia}`;
}
