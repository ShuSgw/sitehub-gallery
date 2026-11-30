import.meta.glob("../images/**/*", { eager: true });
import "./bootstrap";

import Alpine from "alpinejs";

window.Alpine = Alpine;

Alpine.start();

// ページ移動中に、画面の中央でローディングを回す
const loader = document.getElementById("page-loader");
let loaderTimer = null;

// 速く切り替わるページでは、ちらつかないよう、0.15秒たってから表示する
const showLoader = () => {
    clearTimeout(loaderTimer);
    loaderTimer = setTimeout(() => loader?.classList.add("opacity-100"), 150);
};

const hideLoader = () => {
    clearTimeout(loaderTimer);
    loader?.classList.remove("opacity-100");
};

// リンクをクリックしたとき（同じサイト内の、通常の移動だけ）
document.addEventListener("click", (e) => {
    const link = e.target.closest("a[href]");
    if (!link) return;
    // 修飾キー付き・右クリック・新しいタブで開くリンク・ダウンロードは対象外
    if (e.defaultPrevented || e.button !== 0) return;
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    if ((link.target && link.target !== "_self") || link.hasAttribute("download")) return;

    const url = new URL(link.href, location.href);
    // 別のサイト、または同じページ内の移動（#...）は対象外
    if (url.origin !== location.origin) return;
    if (url.pathname === location.pathname && url.search === location.search) return;

    showLoader();
});

// フォームを送信したとき（入力チェックを通ったときだけ、submit が発生する）
document.addEventListener("submit", (e) => {
    if (!e.defaultPrevented) showLoader();
});

// ブラウザの「戻る」で戻ってきたとき、回ったままにならないようにする
window.addEventListener("pageshow", hideLoader);
