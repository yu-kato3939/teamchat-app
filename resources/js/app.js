// 画面の動き（素の JavaScript、フレームワークなし）。
// 使うのは、文字数の表示と、フォームの二重送信の防止だけ（screens.md「共通の扱い」）。

// 文字数の表示（`5 / 30`）。入力に追随し、上限を超えたら赤にする。入力は止めない。
// 数え方は文字（コードポイント）。サーバーの mb_strlen と同じ数にそろえる（Q-46 の想定）。
// サーバー（TrimStrings）と同じ前後の空白と改行は、数える前に除く（Q-46 決定）。
const OUTER_SPACES = /^[\s\u200B]+|[\s\u200B]+$/g;

document.querySelectorAll('[data-count-for]').forEach((counter) => {
    const input = document.getElementById(counter.dataset.countFor);
    const max = Number(counter.dataset.max);
    if (!input) {
        return;
    }

    const update = () => {
        const length = Array.from(input.value.replace(OUTER_SPACES, '')).length;
        counter.textContent = `${length} / ${max}`;
        counter.classList.toggle('is-over', length > max);
    };

    input.addEventListener('input', update);
    update();
});

// 二重送信の防止。送信したら、そのフォームの送信ボタンを押せなくする。
const submitButtons = (form) => form.querySelectorAll('button[type="submit"]');

document.querySelectorAll('form[data-prevent-double-submit]').forEach((form) => {
    form.addEventListener('submit', () => {
        submitButtons(form).forEach((button) => {
            button.disabled = true;
        });
    });
});

// 「戻る」で復元された画面は、押せない状態のまま残ることがある。表示されたときに戻す。
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) {
        return;
    }
    document.querySelectorAll('form[data-prevent-double-submit]').forEach((form) => {
        submitButtons(form).forEach((button) => {
            button.disabled = false;
        });
    });
});
