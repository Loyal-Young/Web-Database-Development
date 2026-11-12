// 在当前三轮中标出与焦点场次同队的比赛。所有导航保留原生链接。
(() => {
    const board = document.querySelector('.bk-tree');
    if (!board) return;
    const cards = Array.from(board.querySelectorAll('[data-bk-teams]'));
    function trace(card) {
        const teams = card.dataset.bkTeams.split(' ');
        for (const other of cards) {
            const related = other !== card && other.dataset.bkTeams.split(' ').some(team => teams.includes(team));
            other.classList.toggle('bk-related', related);
        }
    }
    function clear() {
        for (const other of cards) other.classList.remove('bk-related');
    }
    for (const card of cards) {
        card.addEventListener('pointerenter', () => trace(card));
        card.addEventListener('pointerleave', clear);
        card.addEventListener('focusin', () => trace(card));
        card.addEventListener('focusout', clear);
    }
})();
