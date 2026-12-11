// Report of a WB sync "check" run (nothing is published by it): how many WB cards are new compared with the
// catalog on the site, how many left WB, how many new ones have no recognised category.
// Usage: node scripts/wb-sync-report.mjs  (after sync-wb.mjs and build-catalog.mjs). Prints Markdown; in GitHub
// Actions also writes it to the run summary. Titles and counts only — no prices.
import fs from "node:fs/promises";
import path from "node:path";
import { execFileSync } from "node:child_process";

const root = path.resolve(path.dirname(new URL(import.meta.url).pathname), "..");
const readJson = async (file) => JSON.parse(await fs.readFile(path.join(root, file), "utf8"));

const raw = await readJson("data/products.json");
const built = (await readJson("public/data/catalog.json")).products.filter((p) => String(p.id).startsWith("wb-"));
let before = [], since = null;
try {
  const old = JSON.parse(execFileSync("git", ["show", "HEAD:public/data/catalog.json"], { cwd: root, encoding: "utf8", maxBuffer: 64 << 20 }));
  before = old.products;since = old.summary?.generatedAt ?? null;
} catch {
  console.warn("Previous catalog not found in Git; every card counts as new.");
}
const existing = new Set((await readJson("public/warehouse/wb-existing.json")).ids);
const beforeIds = new Set(before.filter((p) => String(p.id).startsWith("wb-")).map((p) => p.id));
const rawIds = new Set(raw.map((p) => `wb-${p.nmID}`));
const builtIds = new Set(built.map((p) => p.id));

const isNew = (id) => !beforeIds.has(id) && !existing.has(id);
// Cards created on WB since the previous sync (older cards the catalog filters out on purpose are not "new").
const newRaw = raw.filter((p) => !since || (p.createdAt && p.createdAt > since));
const newBuilt = built.filter((p) => isNew(p.id));
const unclassified = newBuilt.filter((p) => (p.categoryIds || []).includes("sports-unclassified"));
const gone = [...beforeIds].filter((id) => !builtIds.has(id));

const lines = [
  "## WB: проверка (на сайте ничего не изменено)",
  "",
  `- Карточек на WB: ${rawIds.size} (было в каталоге сайта: ${beforeIds.size})`,
  `- **Создано на WB с прошлой синхронизации${since ? " (" + since.slice(0, 10) + ")" : ""}: ${newRaw.length} карточек**`,
  `- **Новых товаров в каталоге сайта: ${newBuilt.length}** (цветовые варианты одной модели объединяются в один товар; часть карточек сайт не берёт — не спорт)`,
  `- Из новых без распознанной категории (будут скрыты, «нужно проверить»): ${unclassified.length}`,
  `- Пропали из каталога (сняты с WB или больше не проходят отбор): ${gone.length}`,
  "",
  "Новые карточки после выкладки будут скрыты, пока в кабинете склада не указана базовая цена.",
];
if (newBuilt.length) {
  lines.push("", "| Код | Артикул | Название | Категория |", "|---|---|---|---|");
  for (const p of newBuilt.slice(0, 200)) {
    const cell = (v) => String(v ?? "").replace(/[|\n]/g, " ");
    lines.push(`| ${p.id} | ${cell(p.article)} | ${cell(p.title)} | ${cell((p.categoryIds || [])[0])} |`);
  }
  if (newBuilt.length > 200) lines.push("", `…и ещё ${newBuilt.length - 200}`);
}
if (gone.length) lines.push("", "Пропали: " + gone.slice(0, 100).join(", ") + (gone.length > 100 ? " …" : ""));
const text = lines.join("\n") + "\n";
console.log(text);
if (process.env.GITHUB_STEP_SUMMARY) await fs.appendFile(process.env.GITHUB_STEP_SUMMARY, text);
