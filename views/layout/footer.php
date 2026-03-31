<?php
/**
 * ============================================================================
 * FOOTER.PHP — Pied de page commun à toutes les pages
 * ============================================================================
 * 
 * Ferme les balises ouvertes dans header.php :
 *   - </main> (contenu principal)
 *   - <footer> (pied de page)
 *   - </body> et </html>
 * 
 * ============================================================================
 */
?>
    </main>
    <!-- Fin du contenu principal -->

    <!-- ================================================================
         PIED DE PAGE
         ================================================================ -->
    <footer class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> KanbanFlow &mdash; Application de Gestion de Projets Agile</p>
            <p class="footer-sub">Projet pedagogique &middot; PHP pur + MySQL &middot; Aucun JavaScript</p>
        </div>
    </footer>
</body>
</html>
