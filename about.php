<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/header.php';
?>

<div class="animated delay-1" style="max-width: 1100px; margin: 0 auto; padding: 2rem 0;">
    
    <!-- Hero Section -->
    <div style="display: flex; flex-wrap: wrap; gap: 4rem; align-items: center; margin-bottom: 6rem; background: var(--surface); padding: 3rem; border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); border: 1px solid var(--border);">
        <div style="flex: 1; min-width: 300px;">
            <div style="display: inline-block; padding: 0.5rem 1rem; background: var(--primary-light); color: var(--primary-dark); font-weight: 600; border-radius: 99px; margin-bottom: 1.5rem; font-size: 0.9rem; letter-spacing: 1px; text-transform: uppercase;"><i class="fa-solid fa-leaf"></i> Our Story</div>
            <h1 style="font-size: 3.5rem; font-family: var(--font-serif); color: var(--secondary); margin-bottom: 1.5rem; line-height: 1.1;">We believe cooking should be an adventure.</h1>
            <p style="font-size: 1.15rem; color: var(--text-muted); margin-bottom: 2rem; line-height: 1.8;">Plateful is more than just a recipe book. It is a global community of passionate food lovers, professional chefs, and adventurous home cooks who believe that every meal has a story worth sharing.</p>
            <div style="display: flex; flex-wrap: wrap; gap: 1rem;">
                <?php if (!$isLoggedIn): ?>
                    <a href="signup.php" class="btn btn-primary" style="padding: 1rem 2rem; font-size: 1.1rem; border-radius: 99px;">Join Our Kitchen</a>
                <?php endif; ?>
                <a href="index.php" class="btn btn-secondary" style="padding: 1rem 2rem; font-size: 1.1rem; border-radius: 99px; background: transparent; color: var(--secondary); border: 2px solid var(--border); box-shadow: none;">Explore Recipes</a>
            </div>
        </div>
        <div style="flex: 1; min-width: 300px; position: relative;">
            <div style="position: absolute; top: -20px; left: -20px; width: 100%; height: 100%; background: var(--primary-light); border-radius: var(--radius-lg); z-index: 0;"></div>
            <img src="https://images.unsplash.com/photo-1556910103-1c02745aae4d?auto=format&fit=crop&w=800&q=80" alt="Cooking together" style="width: 100%; border-radius: var(--radius-lg); position: relative; z-index: 1; box-shadow: var(--shadow-lg); object-fit: cover; aspect-ratio: 4/3;">
        </div>
    </div>

    <!-- Core Values -->
    <div style="text-align: center; margin-bottom: 4rem;" class="animated delay-2">
        <h2 style="font-family: var(--font-serif); font-size: 2.8rem; color: var(--secondary); margin-bottom: 1rem;">Our Core Values</h2>
        <p style="color: var(--text-muted); font-size: 1.15rem; max-width: 600px; margin: 0 auto;">Everything we do at Plateful is centered around making excellent culinary experiences accessible to all.</p>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2.5rem; margin-bottom: 6rem;" class="animated delay-3">
        <div class="feature-card" style="padding: 2.5rem; background: var(--surface); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); border: 1px solid var(--border); transition: transform 0.3s; cursor: default;">
            <div style="width: 70px; height: 70px; background: #ffe4e6; color: #e11d48; border-radius: 20px; display: flex; align-items: center; justify-content: center; font-size: 2rem; margin-bottom: 1.5rem; transform: rotate(-5deg);">
                <i class="fa-solid fa-camera-retro"></i>
            </div>
            <h3 style="font-size: 1.5rem; margin-bottom: 1rem; color: var(--secondary);">Beautiful Presentation</h3>
            <p style="color: var(--text-muted); line-height: 1.7;">Your recipes deserve to look as good as they taste. Our platform cleanly formats your ingredients and instructions perfectly.</p>
        </div>
        
        <div class="feature-card" style="padding: 2.5rem; background: var(--surface); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); border: 1px solid var(--border); transition: transform 0.3s; cursor: default;">
            <div style="width: 70px; height: 70px; background: #dcfce7; color: #059669; border-radius: 20px; display: flex; align-items: center; justify-content: center; font-size: 2rem; margin-bottom: 1.5rem; transform: rotate(5deg);">
                <i class="fa-solid fa-earth-americas"></i>
            </div>
            <h3 style="font-size: 1.5rem; margin-bottom: 1rem; color: var(--secondary);">Global API Sourcing</h3>
            <p style="color: var(--text-muted); line-height: 1.7;">We instantly pull recipes from global open APIs whenever you search, offering you thousands of authentic meals immediately.</p>
        </div>

        <div class="feature-card" style="padding: 2.5rem; background: var(--surface); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); border: 1px solid var(--border); transition: transform 0.3s; cursor: default;">
            <div style="width: 70px; height: 70px; background: #e0e7ff; color: #4f46e5; border-radius: 20px; display: flex; align-items: center; justify-content: center; font-size: 2rem; margin-bottom: 1.5rem; transform: rotate(-5deg);">
                <i class="fa-solid fa-users"></i>
            </div>
            <h3 style="font-size: 1.5rem; margin-bottom: 1rem; color: var(--secondary);">Vibrant Community</h3>
            <p style="color: var(--text-muted); line-height: 1.7;">Save your personal favorites, build your beautiful digital cookbook, and never lose a great recipe again.</p>
        </div>
    </div>
    
    <!-- CTA -->
    <div style="background: linear-gradient(135deg, var(--secondary) 0%, #1e293b 100%); color: white; padding: 5rem 3rem; text-align: center; border-radius: var(--radius-lg); position: relative; overflow: hidden; box-shadow: var(--shadow-lg);">
        <i class="fa-solid fa-utensils" style="position: absolute; right: -20px; bottom: -40px; font-size: 15rem; opacity: 0.05; transform: rotate(-15deg);"></i>
        <h2 style="font-size: 3rem; color: white; margin-bottom: 1.5rem; font-family: var(--font-serif); position: relative; z-index: 1;">Ready to start cooking?</h2>
        <p style="font-size: 1.25rem; opacity: 0.9; margin-bottom: 2.5rem; max-width: 600px; margin-left: auto; margin-right: auto; position: relative; z-index: 1;">Whether you have a family secret recipe or simply want to explore new dishes, there is a place for it on Plateful.</p>
        <div style="position: relative; z-index: 1;">
            <a href="index.php" class="btn btn-primary" style="background: var(--primary); padding: 1.2rem 2.5rem; border-radius: 99px; font-size: 1.1rem; border: none; box-shadow: 0 4px 14px 0 rgba(244,63,94,0.6);"><i class="fa-solid fa-magnifying-glass"></i> Explore Plateful</a>
        </div>
    </div>

</div>

<style>
.feature-card:hover {
    transform: translateY(-10px) !important;
    border-color: var(--primary-light) !important;
    box-shadow: var(--shadow-md) !important;
}
</style>

<?php require_once 'includes/footer.php'; ?>
