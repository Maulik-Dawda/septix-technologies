<?php
$page_title = "Enterprise AI & Machine Learning Solutions in Dubai UAE";
$page_desc = "Enterprise AI & Machine Learning in Dubai, UAE: custom LLMs, bilingual Arabic chatbots, predictive models, and automation.";
$current_page = "services";
require_once __DIR__ . '/../includes/config.php';
$service = $services_data['ai-ml-solutions'];
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Hero -->
<section class="hero-section" style="background: <?php echo $service['banner_gradient']; ?>;">
    <div class="container" style="text-align: center;">
        <div class="section-tag"><i class="fa-solid <?php echo $service['icon']; ?>"></i> Artificial Intelligence in Dubai & UAE</div>
        <h1 class="hero-headline"><?php echo $service['title']; ?></h1>
        <p class="hero-description" style="max-width: 760px; margin-left: auto; margin-right: auto; color: rgba(255,255,255,0.9);">
            <?php echo $service['short_desc']; ?>
        </p>
        <div class="hero-actions">
            <a href="<?php echo $base_url; ?>/contact?service=ai-ml-solutions" class="btn btn-primary">
                Deploy UAE AI Solutions <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>
    </div>
</section>

<!-- Overview -->
<section class="section-padding">
    <div class="container">
        <div class="global-grid">
            <div>
                <div class="section-tag"><i class="fa-solid fa-robot"></i> UAE National AI Vision 2031</div>
                <h2 class="section-title">Harness Enterprise AI <br><span class="text-gradient">For Dubai Business Growth</span></h2>
                <p style="color: var(--clr-text-muted); font-size: 1.05rem; margin-bottom: 20px;">
                    In line with Dubai’s Universal Blueprint for AI and the UAE National Strategy for Artificial Intelligence 2031, Septix Technologies engineers custom machine learning models, bilingual English/Arabic conversational agents, and generative AI integrations.
                </p>
                <p style="color: var(--clr-text-muted); font-size: 1rem; margin-bottom: 24px;">
                    From predictive analytics in Dubai real estate, fintech fraud detection, and luxury e-commerce recommendations to automated workflow robotics, our solutions unlock scalable efficiency.
                </p>
            </div>

            <div>
                <div style="border-radius: var(--radius-lg); overflow: hidden; margin-bottom: 24px; box-shadow: var(--shadow-card); height: 250px;">
                    <img src="<?php echo $base_url . '/' . $service['image']; ?>" alt="Enterprise AI and Machine Learning Agency in Dubai UAE" width="600" height="250" style="width: 100%; height: 100%; object-fit: cover;" loading="eager">
                </div>
                <div style="background: var(--clr-bg-card); border: 1px solid var(--clr-border-glow); border-radius: var(--radius-lg); padding: 36px;">
                    <h3 style="font-size: 1.5rem; margin-bottom: 20px;">AI Capabilities</h3>
                    <ul style="display: flex; flex-direction: column; gap: 14px;">
                        <?php foreach ($service['features'] as $feat): ?>
                            <li style="color: var(--clr-text-main); font-size: 0.95rem; display: flex; align-items: flex-start; gap: 12px;">
                                <i class="fa-solid fa-square-check" style="color: var(--clr-primary-light); font-size: 1.1rem; margin-top: 3px;"></i>
                                <span><?php echo $feat; ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Tech Stack -->
<section class="section-padding" style="background: rgba(13, 18, 36, 0.5);">
    <div class="container">
        <div style="text-align: center; margin-bottom: 40px;">
            <div class="section-tag"><i class="fa-solid fa-layer-group"></i> AI Tech Stack</div>
            <h2 class="section-title">ML Frameworks & AI Ecosystems</h2>
        </div>

        <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 12px;">
            <?php foreach ($service['tech_stack'] as $tech): ?>
                <div style="background: var(--clr-bg-card); border: 1px solid var(--clr-border-glow); padding: 12px 24px; border-radius: var(--radius-full); font-weight: 600; color: var(--clr-primary-light);">
                    <i class="fa-solid fa-brain" style="margin-right: 8px;"></i> <?php echo $tech; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
