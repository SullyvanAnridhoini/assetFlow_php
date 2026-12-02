<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">
                <?= e($pageTitle ?? 'Archiver un produit') ?>
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Archiver l'équipement.
            </p>
        </div>
        <a href="/parc" class="text-sm text-slate-600 hover:text-slate-900 transition">
            &larr; Retour
        </a>
    </div>

    <?php if (!empty($asset)): ?>
        <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <span class="font-mono text-sm font-medium text-slate-900">
                    <?= e($asset['code_inventaire']) ?>
                </span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                    <?= e(ucfirst($asset['statut'])) ?>
                </span>
            </div>

            <div class="p-6 space-y-4 text-sm">
                <div class="grid grid-cols-3 gap-4">
                    <span class="text-slate-500">Désignation</span>
                    <span class="col-span-2 font-medium text-slate-900">
                        <?= e($asset['designation']) ?>
                    </span>
                </div>

                <div class="grid grid-cols-3 gap-4">
                    <span class="text-slate-500">Type</span>
                    <span class="col-span-2 capitalize text-slate-700">
                        <?= e($asset['type']) ?>
                    </span>
                </div>

                <div class="grid grid-cols-3 gap-4">
                    <span class="text-slate-500">Valeur d'achat</span>
                    <span class="col-span-2 font-mono text-slate-700">
                        <?= number_format((float) $asset['valeur_achat'], 2, ',', ' ') ?> &euro;
                    </span>
                </div>
            </div>

            <form method="POST" action="" class="px-6 py-4 bg-slate-50 border-t border-slate-200 space-y-4">
                <input type="hidden" name="id" value="<?= (int) $asset['id'] ?>">

                <div>
                    <label for="motif_rebut" class="block text-sm font-medium text-slate-700 mb-1">
                        Motif d'archivage (rebut) <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="motif_rebut"
                        name="motif_rebut"
                        required
                        value="<?= e($asset['motif_rebut'] ?? '') ?>"
                        placeholder="Ex: Matériel obsolète, panne matérielle..."
                        class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900 bg-white text-slate-900"
                    >
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <a href="/parc"
                       class="px-4 py-2 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 transition">
                        Annuler
                    </a>
                    <button type="submit"
                            class="px-4 py-2 text-sm font-medium text-white bg-amber-600 rounded-lg hover:bg-amber-700 transition">
                        Confirmer l'archivage
                    </button>
                </div>
            </form>
        </div>
    <?php else: ?>
        <div class="bg-white border border-slate-200 rounded-xl p-6 text-center text-sm text-slate-500">
            Produit introuvable.
        </div>
    <?php endif; ?>
</div>