<?php
$field = static fn(string $name): string => e($old[$name] ?? '');
$inputClass = 'w-full px-3 py-2.5 text-sm border rounded-lg ';
?>
<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-xs font-semibold uppercase tracking-wider text-brand-600">Référentiel Matériel</div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Enregistrer un matériel</h1>
            <p class="text-sm text-slate-500 mt-1">Le matériel est créé avec le statut « disponible ».</p>
        </div>
        <a href="index.php?route=assets"
            class="inline-flex items-center px-4 py-2 border border-slate-300 rounded-lg text-sm font-medium text-slate-700 bg-white hover:bg-slate-50 transition shadow-sm">
            &larr; Parc matériel
        </a>
    </div>

    <?php if ($created): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm rounded-lg p-4">
            Matériel enregistré avec succès.
        </div>
    <?php endif; ?>

    <?php if (isset($errors['global'])): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 text-sm rounded-lg p-4"><?= e($errors['global']) ?></div>
    <?php endif; ?>

    <form method="POST" action="index.php?route=form" novalidate
        class="bg-white border border-slate-200 rounded-xl shadow-sm p-6 space-y-5">

        <div>
            <label for="code_inventaire" class="block mb-1 text-sm font-medium text-slate-700">Code d'inventaire</label>
            <input type="text" id="code_inventaire" name="code_inventaire" value="<?= $field('code_inventaire') ?>"
                placeholder="AST-00009" maxlength="9" required
                class="<?= $inputClass ?><?= isset($errors['code_inventaire']) ? 'border-rose-400' : 'border-slate-300' ?>">
            <?php if (isset($errors['code_inventaire'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($errors['code_inventaire']) ?></p><?php endif; ?>
        </div>

        <div>
            <label for="designation" class="block mb-1 text-sm font-medium text-slate-700">Désignation</label>
            <input type="text" id="designation" name="designation" value="<?= $field('designation') ?>" maxlength="150" required
                class="<?= $inputClass ?><?= isset($errors['designation']) ? 'border-rose-400' : 'border-slate-300' ?>">
            <?php if (isset($errors['designation'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($errors['designation']) ?></p><?php endif; ?>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <label for="type" class="block mb-1 text-sm font-medium text-slate-700">Type</label>
                <select id="type" name="type" required
                    class="<?= $inputClass ?><?= isset($errors['type']) ? 'border-rose-400' : 'border-slate-300' ?>">
                    <?php foreach ($types as $t): ?>
                        <option value="<?= e($t) ?>" <?= ($old['type'] ?? '') === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['type'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($errors['type']) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="date_achat" class="block mb-1 text-sm font-medium text-slate-700">Date d'achat</label>
                <input type="date" id="date_achat" name="date_achat" value="<?= $field('date_achat') ?>" required
                    class="<?= $inputClass ?><?= isset($errors['date_achat']) ? 'border-rose-400' : 'border-slate-300' ?>">
                <?php if (isset($errors['date_achat'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($errors['date_achat']) ?></p><?php endif; ?>
            </div>
        </div>

        <div>
            <label for="valeur_achat" class="block mb-1 text-sm font-medium text-slate-700">Valeur d'achat (&euro;)</label>
            <input type="text" inputmode="decimal" id="valeur_achat" name="valeur_achat" value="<?= $field('valeur_achat') ?>" placeholder="1199.99" required
                class="<?= $inputClass ?><?= isset($errors['valeur_achat']) ? 'border-rose-400' : 'border-slate-300' ?>">
            <?php if (isset($errors['valeur_achat'])): ?><p class="mt-1 text-xs text-rose-600"><?= e($errors['valeur_achat']) ?></p><?php endif; ?>
        </div>

        <button type="submit"
            class="inline-flex items-center px-4 py-2 bg-brand-600 hover:bg-brand-500 text-white rounded-lg text-sm font-medium transition shadow-sm">
            Enregistrer
        </button>
    </form>
</div>
