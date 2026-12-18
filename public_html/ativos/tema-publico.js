const alternarTema = document.querySelector('#tema-publico');
const temasPublicos = { sistema: 'Sistema', light: 'Claro', dark: 'Escuro' };
const opcoesTema = Object.keys(temasPublicos);
let temaPublico = 'sistema';

try {
    const salvo = localStorage.getItem('ne4x_tema');
    if (opcoesTema.includes(salvo)) temaPublico = salvo;
} catch {}

function exibirTemaPublico() {
    document.documentElement.dataset.tema = temaPublico;
    alternarTema.textContent = `Tema: ${temasPublicos[temaPublico]}`;
}

if (alternarTema) {
    exibirTemaPublico();
    alternarTema.hidden = false;
    alternarTema.addEventListener('click', () => {
        temaPublico = opcoesTema[(opcoesTema.indexOf(temaPublico) + 1) % opcoesTema.length];
        exibirTemaPublico();
        try { localStorage.setItem('ne4x_tema', temaPublico); } catch {}
    });
}

for (const link of document.querySelectorAll('[data-idioma-publico]')) {
    link.addEventListener('click', () => {
        document.cookie = `ne4x_lang=${link.dataset.idiomaPublico};path=/;max-age=31536000;SameSite=Lax`;
    });
}
