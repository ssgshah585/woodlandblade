<div class="mb-6">
  <span class="wb-label">Search Engine Optimization</span>
  <h1 class="wb-heading text-3xl font-semibold">Sitewide SEO, Structured Data &amp; 301 Redirects</h1>
</div>

<div class="grid gap-6 lg:grid-cols-12 items-start">
  <form action="<?= e(url('/admin/website/seo/save')) ?>" method="post" enctype="multipart/form-data" class="lg:col-span-6 wb-card p-6 space-y-4 text-xs">
    <?= csrf_field() ?>
    <h2 class="font-serif text-xl text-gold">Meta Tags, Indexing &amp; Open Graph</h2>
    <div><label class="block text-silver mb-1">Homepage SEO Title</label><input type="text" name="homepage_seo_title" value="<?= e($settings['homepage_seo_title'] ?? '') ?>" class="wb-input text-xs"></div>
    <div><label class="block text-silver mb-1">Homepage Meta Description (max 160 chars recommended)</label><textarea name="homepage_seo_description" rows="2" class="wb-input text-xs"><?= e($settings['homepage_seo_description'] ?? '') ?></textarea></div>
    <div><label class="block text-silver mb-1">Primary SEO Keywords</label><input type="text" name="seo_keywords" value="<?= e($settings['seo_keywords'] ?? '') ?>" class="wb-input text-xs"></div>
    <div><label class="block text-silver mb-1">Google Search Console Verification Code (Optional)</label><input type="text" name="seo_google_verification" value="<?= e($settings['seo_google_verification'] ?? '') ?>" placeholder="google-site-verification token" class="wb-input text-xs"></div>
    <div class="grid grid-cols-2 gap-3">
      <div><label class="block text-silver mb-1">Default OG Image Path</label><input type="text" name="seo_og_default_image" value="<?= e($settings['seo_og_default_image'] ?? 'assets/images/hero/hero-damascus.jpg') ?>" class="wb-input text-xs"></div>
      <div><label class="block text-silver mb-1">Or Upload New OG Image</label><input type="file" name="og_image_file" accept="image/*" class="text-[11px] text-silver w-full"></div>
    </div>
    <label class="flex items-center gap-2 font-semibold"><input type="checkbox" name="seo_robots_index" value="1" <?= ($settings['seo_robots_index'] ?? '1') === '1' ? 'checked' : '' ?>> Allow Search Engines to Index Storefront (index, follow)</label>
    <button type="submit" class="wb-btn-primary text-xs">Save SEO Configuration</button>
    <div class="rounded-lg border border-white/10 bg-obsidian/70 p-3 text-[11px] text-silver space-y-1">
      <p>XML Sitemap (includes Categories, Products, CMS Pages &amp; Articles): <a href="<?= e(url('/sitemap.xml')) ?>" target="_blank" class="text-gold underline">/sitemap.xml</a></p>
      <p>Robots Directives: <a href="<?= e(url('/robots.txt')) ?>" target="_blank" class="text-gold underline">/robots.txt</a></p>
    </div>
  </form>

  <div class="lg:col-span-6 wb-card p-6 space-y-5">
    <div>
      <h2 class="font-serif text-xl text-gold mb-3">Add Custom 301 Redirect</h2>
      <form action="<?= e(url('/admin/website/seo/redirect/store')) ?>" method="post" class="grid grid-cols-5 gap-2 text-xs">
        <?= csrf_field() ?>
        <input type="text" name="old_path" required placeholder="/old-slug" class="wb-input text-xs col-span-2">
        <input type="text" name="new_path" required placeholder="/product/new-slug" class="wb-input text-xs col-span-2">
        <button type="submit" class="wb-btn-secondary text-xs">Add 301</button>
      </form>
    </div>

    <div class="overflow-x-auto">
      <h2 class="font-serif text-xl text-gold mb-3">Active 301 URL Redirects (<?= count($redirects) ?>)</h2>
      <table class="w-full text-left text-xs">
        <thead class="border-b border-white/10 text-[10px] uppercase text-silver"><tr><th class="py-2">Old Path</th><th class="py-2">New Path</th><th class="py-2 text-right">Hits</th><th class="py-2 text-right">Action</th></tr></thead>
        <tbody class="divide-y divide-white/5">
          <?php foreach ($redirects as $rd): ?>
            <tr>
              <td class="py-2 text-silver"><?= e($rd['old_path']) ?></td>
              <td class="py-2 text-gold"><?= e($rd['new_path']) ?></td>
              <td class="py-2 text-right"><?= (int) $rd['hit_count'] ?></td>
              <td class="py-2 text-right">
                <form action="<?= e(url('/admin/website/seo/redirect/delete/' . $rd['id'])) ?>" method="post"><?= csrf_field() ?><button class="text-red-300 hover:underline">Remove</button></form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
