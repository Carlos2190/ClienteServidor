    </main>
    
    <footer class="footer">
        <div class="container">
            <p>Sistema de Gestión de Gimnasio - Arquitectura Cliente-Servidor con MVC</p>
            <p><small>CLIENTE: Navegador Web | SERVIDOR: PHP + PostgreSQL</small></p>
            <?php if (getenv('MOSTRAR_NODOS')) : ?>
                <p><small>
                    NODO 1 (cliente): <?php echo htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? ''); ?> →
                    NODO 2 (servidor): <?php echo htmlspecialchars($_SERVER['SERVER_ADDR'] ?? ''); ?>
                </small></p>
            <?php endif; ?>
        </div>
    </footer>
    
    <script src="/assets/js/main.js"></script>
</body>
</html>




