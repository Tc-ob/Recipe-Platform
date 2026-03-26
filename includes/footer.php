    </main>
    <footer class="no-print" style="background: var(--secondary); color: white; padding: 4rem 2rem 1.5rem; margin-top: 5rem;">
        <div style="max-width: 1100px; margin: 0 auto; display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 4rem; margin-bottom: 4rem;">
            <div>
                <h3 style="font-family: var(--font-serif); font-size: 2rem; margin-bottom: 1rem;"><i class="fa-solid fa-utensils" style="color: var(--primary);"></i> Plateful</h3>
                <p style="color: #94a3b8; line-height: 1.7; margin-bottom: 1.5rem; font-size: 0.95rem;">Explore, share, and celebrate recipes from kitchens across the globe. Join our active community of culinary enthusiasts today.</p>
                <div style="display: flex; gap: 0.75rem;">
                    <a href="#" style="color: white; background: rgba(255,255,255,0.05); width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 50%; transition: all 0.3s;" onmouseover="this.style.background='var(--primary)'; this.style.transform='translateY(-3px)';" onmouseout="this.style.background='rgba(255,255,255,0.05)'; this.style.transform='translateY(0)';"><i class="fa-brands fa-facebook-f"></i></a>
                    <a href="#" style="color: white; background: rgba(255,255,255,0.05); width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 50%; transition: all 0.3s;" onmouseover="this.style.background='var(--primary)'; this.style.transform='translateY(-3px)';" onmouseout="this.style.background='rgba(255,255,255,0.05)'; this.style.transform='translateY(0)';"><i class="fa-brands fa-twitter"></i></a>
                    <a href="#" style="color: white; background: rgba(255,255,255,0.05); width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 50%; transition: all 0.3s;" onmouseover="this.style.background='var(--primary)'; this.style.transform='translateY(-3px)';" onmouseout="this.style.background='rgba(255,255,255,0.05)'; this.style.transform='translateY(0)';"><i class="fa-brands fa-instagram"></i></a>
                    <a href="#" style="color: white; background: rgba(255,255,255,0.05); width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 50%; transition: all 0.3s;" onmouseover="this.style.background='var(--primary)'; this.style.transform='translateY(-3px)';" onmouseout="this.style.background='rgba(255,255,255,0.05)'; this.style.transform='translateY(0)';"><i class="fa-brands fa-youtube"></i></a>
                </div>
            </div>
            
            <div>
                <h4 style="font-size: 1.2rem; margin-bottom: 1.5rem; color: white;">Quick Links</h4>
                <ul style="list-style: none; padding: 0;">
                    <li style="margin-bottom: 0.8rem;"><a href="index.php" style="color: #94a3b8; text-decoration: none; transition: color 0.2s;" onmouseover="this.style.color='white'" onmouseout="this.style.color='#94a3b8'"><i class="fa-solid fa-chevron-right" style="font-size: 0.7rem; margin-right: 0.5rem; color: var(--primary);"></i> Home Feed</a></li>
                    <li style="margin-bottom: 0.8rem;"><a href="about.php" style="color: #94a3b8; text-decoration: none; transition: color 0.2s;" onmouseover="this.style.color='white'" onmouseout="this.style.color='#94a3b8'"><i class="fa-solid fa-chevron-right" style="font-size: 0.7rem; margin-right: 0.5rem; color: var(--primary);"></i> Our Story</a></li>
                    <li style="margin-bottom: 0.8rem;"><a href="signup.php" style="color: #94a3b8; text-decoration: none; transition: color 0.2s;" onmouseover="this.style.color='white'" onmouseout="this.style.color='#94a3b8'"><i class="fa-solid fa-chevron-right" style="font-size: 0.7rem; margin-right: 0.5rem; color: var(--primary);"></i> Join the Community</a></li>
                    <li style="margin-bottom: 0.8rem;"><a href="login.php" style="color: #94a3b8; text-decoration: none; transition: color 0.2s;" onmouseover="this.style.color='white'" onmouseout="this.style.color='#94a3b8'"><i class="fa-solid fa-chevron-right" style="font-size: 0.7rem; margin-right: 0.5rem; color: var(--primary);"></i> Member Login</a></li>
                </ul>
            </div>
            
            <div>
                <h4 style="font-size: 1.2rem; margin-bottom: 1.5rem; color: white;">Weekly Newsletter</h4>
                <p style="color: #94a3b8; margin-bottom: 1.2rem; line-height: 1.6; font-size: 0.95rem;">Join 15,000+ subscribers getting our best recipes and tips sent straight to their inbox.</p>
                <form action="#" method="POST" style="display: flex; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                    <input type="email" placeholder="Your email address" style="flex: 1; padding: 0.9rem; border: none; border-radius: var(--radius-md) 0 0 var(--radius-md); outline: none; font-family: inherit;">
                    <button type="button" style="background: var(--primary); color: white; border: none; padding: 0 1.5rem; border-radius: 0 var(--radius-md) var(--radius-md) 0; cursor: pointer; font-size: 1.1rem; transition: background 0.2s;" onmouseover="this.style.background='var(--primary-dark)'" onmouseout="this.style.background='var(--primary)'"><i class="fa-solid fa-paper-plane"></i></button>
                </form>
            </div>
        </div>
        <div style="border-top: 1px solid rgba(255,255,255,0.05); padding-top: 2rem; display: flex; justify-content: space-between; align-items: center; max-width: 1100px; margin: 0 auto; flex-wrap: wrap; gap: 1rem;">
            <div style="color: #64748b; font-size: 0.9rem;">
                &copy; <?php echo date('Y'); ?> Plateful Recipe Platform. All rights reserved.
            </div>
            <div style="color: #64748b; font-size: 0.9rem;">
                Crafted with <i class="fa-solid fa-heart" style="color: var(--primary); margin: 0 0.2rem;"></i> for food lovers.
            </div>
        </div>
    </footer>
</body>
</html>
