// ホーム用: ログインしない人向けに、ブラウザの localStorage へサイトを保存する
const GUEST_KEY = "sitehub.guestSites.v1";

export default (ogpUrl) => ({
    ogpUrl,
    sites: [],
    form: {
        name: "",
        url: "",
    }, // 追加フォームの入力
    editing: null, // 編集中のサイト（null なら、一覧を表示）
    error: "",

    // 画面が出たときに、1回だけ動く（保存済みのデータを読み込む）
    init() {
        this.sites = this.load();
    },

    // localStorage から読む（壊れたデータや、使えない環境でも、空の配列を返す）
    load() {
        try {
            const raw = localStorage.getItem(GUEST_KEY);
            const list = raw ? JSON.parse(raw) : [];
            return Array.isArray(list) ? list : [];
        } catch {
            return [];
        }
    },

    // localStorage へ書く（成功したら true、失敗したら false）
    save() {
        try {
            localStorage.setItem(GUEST_KEY, JSON.stringify(this.sites));
            return true;
        } catch {
            return false;
        }
    },

    // 名前とURLを検査する。問題があれば { error }、なければ { name, url } を返す
    // excludeId: 編集中のサイト自身は、重複チェックから外す
    check(name, url, excludeId = null) {
        name = name.trim();
        const input = url.trim();
        // 「://」が無ければ、https:// を補う
        const fullUrl =
            input && !input.includes("://") ? "https://" + input : input;

        if (!name || !fullUrl) return { error: "名前とURLを入力してください" };
        if (name.length > 100) return { error: "名前は100文字までです" };
        if (fullUrl.length > 2048) return { error: "URLが長すぎます" };

        // http / https の URL だけ許可する（javascript: などは危険なので、弾く）
        let parsed;
        try {
            parsed = new URL(fullUrl);
        } catch {
            return { error: "URLの形が正しくありません" };
        }
        if (!["http:", "https:"].includes(parsed.protocol)) {
            return { error: "http または https のURLを入力してください" };
        }

        // 同じURLが、すでにあるか
        if (
            this.sites.some((s) => s.id !== excludeId && s.url === parsed.href)
        ) {
            return { error: "このURLは、すでに保存されています" };
        }

        return { name, url: parsed.href };
    },

    // サイトを追加する
    add() {
        if (this.sites.length >= 100) {
            this.error =
                "保存できるのは100件までです。不要なものを消してください";
            return;
        }
        const result = this.check(this.form.name, this.form.url);
        if (result.error) {
            this.error = result.error;
            return;
        }

        // 新しいものを、先頭に入れる（updatedAt は、編集するまで空）
        const id = crypto.randomUUID
            ? crypto.randomUUID()
            : Date.now().toString(36);
        this.sites.unshift({
            id,
            name: result.name,
            url: result.url,
            memo: "",
            createdAt: new Date().toISOString(),
            updatedAt: null,
        });

        // 保存に失敗したら、入れたものを取り消して、知らせる
        if (!this.save()) {
            this.sites.shift();
            this.error =
                "保存できませんでした（ブラウザの保存領域が使えない、または満杯です）";
            return;
        }

        this.form = { name: "", url: "" };
        this.error = "";

        // 裏で、OGP画像を取りに行く（待たずに、画面は先に進む）
        this.fetchOgp(id);
    },

    // 編集画面を開く（元のデータを、コピーして編集する）
    startEdit(site) {
        this.editing = {
            id: site.id,
            name: site.name,
            url: site.url,
            memo: site.memo ?? "",
        };
        this.error = "";
        window.scrollTo({ top: 0 });
    },

    // 編集をやめて、一覧に戻る
    cancelEdit() {
        this.editing = null;
        this.error = "";
    },

    // 編集内容を保存する
    saveEdit() {
        const result = this.check(
            this.editing.name,
            this.editing.url,
            this.editing.id,
        );
        if (result.error) {
            this.error = result.error;
            return;
        }
        const memo = this.editing.memo.trim();
        if (memo.length > 500) {
            this.error = "メモは500文字までです";
            return;
        }

        const site = this.sites.find((s) => s.id === this.editing.id);
        if (!site) {
            this.cancelEdit();
            return;
        }

        // URL が変わったか（変わったら、OGP画像を取り直す）
        const urlChanged = site.url !== result.url;
        // 保存に失敗したら、元の値に戻す
        const backup = { ...site };
        Object.assign(site, {
            name: result.name,
            url: result.url,
            memo,
            updatedAt: new Date().toISOString(),
            ogImageUrl: urlChanged ? undefined : site.ogImageUrl,
        });
        if (!this.save()) {
            Object.assign(site, backup);
            this.error =
                "保存できませんでした（ブラウザの保存領域が使えない、または満杯です）";
            return;
        }

        if (urlChanged) this.fetchOgp(site.id);
        this.cancelEdit();
    },

    // サイトを消す
    remove(id) {
        this.sites = this.sites.filter((site) => site.id !== id);
        this.save();
    },
    // サーバーに頼んで、OGP画像のURLを取得し、サイトのデータに保存する
    async fetchOgp(id) {
        const site = this.sites.find((s) => s.id === id);
        if (!site) return;
        const requestedUrl = site.url;

        try {
            const res = await fetch(
                this.ogpUrl + "?url=" + encodeURIComponent(requestedUrl),
                { headers: { Accept: "application/json" } },
            );
            // 失敗（回数制限など）のときは、何も保存しない
            if (!res.ok) return;

            const data = await res.json();

            // 待っている間に、消された・URLが変わったときは、何もしない
            const current = this.sites.find((s) => s.id === id);
            if (!current || current.url !== requestedUrl) return;

            current.ogImageUrl = this.safeImageUrl(
                data.og_image_url,
                requestedUrl,
            );
            this.save();
        } catch {
            // 通信エラーは、無視する（OGP画像は、おまけの機能）
        }
    },

    // 画像のURLを、http/https の絶対URLにそろえる（相対パスは、サイトのURLを基準に直す）
    safeImageUrl(value, base) {
        if (!value) return null;
        try {
            const url = new URL(value, base);
            return ["http:", "https:"].includes(url.protocol) ? url.href : null;
        } catch {
            return null;
        }
    },
});
