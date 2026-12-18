<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-xs font-semibold uppercase tracking-wider text-brand-600">Référentiel Matériel</div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Fiche matériel</h1>
        </div>
        <a href="index.php?route=assets"
            class="inline-flex items-center px-4 py-2 border border-slate-300 rounded-lg text-sm font-medium text-slate-700 bg-white hover:bg-slate-50 transition shadow-sm">
            &larr; Parc matériel
        </a>
    </div>

    <?php if ($archived): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm rounded-lg p-4">
            Matériel mis au rebut. Il reste conservé dans la base (archivage logique).
        </div>
    <?php endif; ?>

    <?php if (isset($errors['global'])): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 text-sm rounded-lg p-4"><?= e($errors['global']) ?></div>
    <?php endif; ?>

    <?php if ($asset === null): ?>
        <div class="bg-white border border-slate-200 p-12 rounded-xl text-center text-sm text-slate-500">
            Matériel introuvable.
        </div>
    <?php else: ?>
        <?php
        $statut = (string) $asset['statut'];
        $badgeClass = match ($statut) {
            'disponible' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'attribue' => 'bg-blue-50 text-blue-700 border-blue-200',
            'maintenance' => 'bg-amber-50 text-amber-700 border-amber-200',
            'rebut' => 'bg-rose-50 text-rose-700 border-rose-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
        ?>
        <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-6 space-y-5">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <div class="font-mono text-sm text-slate-500"><?= e($asset['code_inventaire']) ?></div>
                    <h2 class="text-lg font-bold text-slate-900"><?= e($asset['designation']) ?></h2>
                </div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border <?= $badgeClass ?>">
                    <?= e(ucfirst($statut)) ?>
                </span>
            </div>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="text-xs uppercase font-semibold text-slate-500">Type</dt>
                    <dd class="capitalize text-slate-900"><?= e($asset['type']) ?></dd>
                </div>
                <div>
                    <dt class="text-xs uppercase font-semibold text-slate-500">Date d'achat</dt>
                    <dd class="text-slate-900"><?= e($asset['date_achat']) ?></dd>
                </div>
                <div>
                    <dt class="text-xs uppercase font-semibold text-slate-500">Valeur d'achat</dt>
                    <dd class="text-slate-900"><?= number_format((float) $asset['valeur_achat'], 2, ',', ' ') ?> &euro;</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase font-semibold text-slate-500">Enregistré le</dt>
                    <dd class="text-slate-900"><?= e($asset['created_at'] ?? '') ?></dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs uppercase font-semibold text-slate-500">Affectation en cours</dt>
                    <dd class="text-slate-900">
                        <?php if (!empty($asset['affecte_nom'])): ?>
                            <?= e($asset['affecte_prenom']) ?> <?= e($asset['affecte_nom']) ?>
                            (depuis le <?= e($asset['affecte_date_debut'] ?? '') ?>, retour prévu le <?= e($asset['affecte_date_fin_prevue'] ?? '') ?>)
                        <?php else: ?>
                            <span class="text-slate-400 italic">— Aucune —</span>
                        <?php endif; ?>
                    </dd>
                </div>
                <?php if ($statut === 'rebut'): ?>
                    <div class="sm:col-span-2">
                        <dt class="text-xs uppercase font-semibold text-slate-500">Motif de mise au rebut</dt>
                        <dd class="text-rose-800"><?= e($asset['motif_rebut'] ?? '') ?></dd>
                    </div>
                <?php endif; ?>
            </dl>
        </div>

        <?php if ($statut === 'disponible' || $statut === 'maintenance'): ?>
            <form method="POST" action="index.php?route=archive&id=<?= (int) $asset['id'] ?>" novalidate
                class="bg-white border border-rose-200 rounded-xl shadow-sm p-6 space-y-3">
                <h2 class="text-sm font-bold text-rose-900">Mettre ce matériel au rebut</h2>
                <label for="motif_rebut" class="block text-sm font-medium text-slate-700">Motif (obligatoire)</label>
                <textarea id="motif_rebut" name="motif_rebut" rows="3" maxlength="255"
                    class="w-full px-3 py-2.5 text-sm border rounded-lg <?= isset($errors['motif_rebut']) ? 'border-rose-400' : 'border-slate-300' ?>"><?= e($motif) ?></textarea>
                <?php if (isset($errors['motif_rebut'])): ?>
                    <p class="text-xs text-rose-600"><?= e($errors['motif_rebut']) ?></p>
                <?php endif; ?>
                <button type="submit"
                    class="px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white rounded-lg text-sm font-medium transition">
                    Mettre au rebut
                </button>
            </form>
        <?php elseif ($statut === 'attribue'): ?>
            <div class="bg-amber-50 border border-amber-200 text-amber-800 text-sm rounded-lg p-4">
                Ce matériel est attribué : il doit être restitué avant d'être mis au rebut.
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
