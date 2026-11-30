// ホーム用: ログインしない人向けに、ブラウザの localStorage へサイトを保存する
const GUEST_KEY = "sitehub.guestSites.v1";
const CATEGORY_KEY = "sitehub.guestCategories.v1";

export default (ogpUrl) => ({
    ogpUrl,
    sites: [],
    categories: [],
    categoryForm: "", // カテゴリ追加の入力
    filterCategoryId: null, // 絞り込み中のカテゴリ（null なら、すべて）
    sort: "newest", // 並べ替え（ダッシュボードと同じ4種類）
    sortOptions: [
        { key: "newest", label: "追加が新しい順" },
        { key: "updated", label: "更新が新しい順" },
        { key: "oldest", label: "追加が古い順" },
        { key: "name", label: "名前順" },
    ],
    form: {
        name: "",
        url: "",
    }, // 追加フォームの入力
    editing: null, // 編集中のサイト（null なら、一覧を表示）
    managing: false,
    error: "",

    // 画面が出たときに、1回だけ動く（保存済みのデータを読み込む）
    init() {
        this.sites = this.load();
        this.categories = this.loadCategories();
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
            categoryId: null,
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

    // ----- カテゴリ -----

    // カテゴリを localStorage から読む
    loadCategories() {
        try {
            const raw = localStorage.getItem(CATEGORY_KEY);
            const list = raw ? JSON.parse(raw) : [];
            return Array.isArray(list) ? list : [];
        } catch {
            return [];
        }
    },

    // カテゴリを localStorage へ書く（成功したら true）
    saveCategories() {
        try {
            localStorage.setItem(CATEGORY_KEY, JSON.stringify(this.categories));
            return true;
        } catch {
            return false;
        }
    },

    // カテゴリを追加する
    addCategory() {
        const name = this.categoryForm.trim();
        if (!name) {
            this.error = "カテゴリ名を入力してください";
            return;
        }
        if (name.length > 30) {
            this.error = "カテゴリ名は30文字までです";
            return;
        }
        if (this.categories.length >= 20) {
            this.error = "カテゴリは20個までです";
            return;
        }
        if (this.categories.some((c) => c.name === name)) {
            this.error = "同じ名前のカテゴリが、すでにあります";
            return;
        }

        this.categories.push({
            id: crypto.randomUUID
                ? crypto.randomUUID()
                : Date.now().toString(36),
            name,
        });

        // 保存に失敗したら、取り消して、知らせる
        if (!this.saveCategories()) {
            this.categories.pop();
            this.error =
                "保存できませんでした（ブラウザの保存領域が使えない、または満杯です）";
            return;
        }
        this.categoryForm = "";
        this.error = "";
    },

    // カテゴリを消す（そのカテゴリのサイトは、「未分類」に戻す）
    removeCategory(id) {
        this.categories = this.categories.filter((c) => c.id !== id);
        this.sites.forEach((site) => {
            if (site.categoryId === id) site.categoryId = null;
        });
        if (this.filterCategoryId === id) this.filterCategoryId = null;
        this.saveCategories();
        this.save();
    },

    // カテゴリ管理の画面を開く・閉じる（編集中なら、閉じたあと、編集画面に戻る）
    openCategories() {
        this.managing = true;
        this.error = "";
        window.scrollTo({ top: 0 });
    },
    closeCategories() {
        this.managing = false;
        this.error = "";
    },

    // そのカテゴリを使っているサイトの数
    countSites(categoryId) {
        return this.sites.filter((site) => site.categoryId === categoryId)
            .length;
    },

    // カテゴリの ID から、名前を返す（なければ null）
    categoryName(id) {
        return this.categories.find((c) => c.id === id)?.name ?? null;
    },

    // 絞り込みと並べ替えをした後の一覧（元の this.sites は、並べ替えない）
    get visibleSites() {
        const list = this.filterCategoryId
            ? this.sites.filter((s) => s.categoryId === this.filterCategoryId)
            : [...this.sites];

        // 日時の文字（ISO形式）を、比べられる数字にする（空なら null）
        const time = (iso) => (iso ? new Date(iso).getTime() : null);
        // 追加日の新しい順（同じ日時のときの、順番を安定させるために使う）
        const byCreatedDesc = (a, b) =>
            (time(b.createdAt) ?? 0) - (time(a.createdAt) ?? 0);

        switch (this.sort) {
            case "updated":
                // 更新日の新しい順。一度も編集していないもの（空）は、後ろに並べる
                return list.sort((a, b) => {
                    const ta = time(a.updatedAt);
                    const tb = time(b.updatedAt);
                    if (ta === null && tb === null) return byCreatedDesc(a, b);
                    if (ta === null) return 1;
                    if (tb === null) return -1;
                    return tb - ta;
                });
            case "oldest":
                return list.sort((a, b) => -byCreatedDesc(a, b));
            case "name":
                return list.sort((a, b) => a.name.localeCompare(b.name, "ja"));
            default:
                return list.sort(byCreatedDesc);
        }
    },

    // 日時の文字を、「2026/11/30」の形にする（空や、おかしな値なら「—」）
    formatDate(iso) {
        if (!iso) return "—";
        const date = new Date(iso);
        if (Number.isNaN(date.getTime())) return "—";
        return date.toLocaleDateString("ja-JP", {
            year: "numeric",
            month: "2-digit",
            day: "2-digit",
        });
    },

    // 編集画面を開く（元のデータを、コピーして編集する）
    startEdit(site) {
        this.editing = {
            id: site.id,
            name: site.name,
            url: site.url,
            memo: site.memo ?? "",
            categoryId: site.categoryId ?? "", // 未分類は、空文字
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

        // 選ばれたカテゴリが、実在するかを確かめる（なければ、未分類）
        const categoryId = this.categories.some(
            (c) => c.id === this.editing.categoryId,
        )
            ? this.editing.categoryId
            : null;

        // URL が変わったか（変わったら、OGP画像を取り直す）
        const urlChanged = site.url !== result.url;
        // 保存に失敗したら、元の値に戻す
        const backup = { ...site };
        Object.assign(site, {
            name: result.name,
            url: result.url,
            memo,
            updatedAt: new Date().toISOString(),
            categoryId,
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
