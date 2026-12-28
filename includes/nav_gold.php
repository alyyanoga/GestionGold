  <!-- NAVBAR -->
  <!-- BOUTON MOBILE -->
<button class="btn-toggle" onclick="toggleSidebar()">
    ☰
</button>
    <nav class="top-navbar">

        <!-- MENU -->
        <ul class="menu-top-navbar">

            <li>
                <a href="../pages/_a_gold.php"  class="<?php if($page == '_a_gold') echo 'active'; ?>">

                   <i class="bi bi-clipboard-plus-fill"></i>

                    ACHAT OR

                </a>
            </li>

            <li>
                <a href="../pages/_v_gold.php"  class="<?php if($page == '_v_gold') echo 'active'; ?>">

                   <i class="bi bi-clipboard-minus-fill"></i>

                    VENTE OR

                </a>
            </li>

            <li>
               <a href="../pages/_stock_or.php" class="<?php if($page == '_stock_or') echo 'active'; ?>">

                   <i class="bi bi-bar-chart-line-fill"></i>

                   STOCK OR

               </a>
           </li>

           <li>
               <a href="../pages/_engagement_achat.php" class="<?php if($page == '_engagement_achat') echo 'active'; ?>">

                   <i class="bi bi-bar-chart-line-fill"></i>

                   ENGAGEMENT ACHAT

               </a>
           </li>

           
           <li>
               <a href="../pages/_engagement_vente.php" class="<?php if($page == '_engagement_vente') echo 'active'; ?>">

                   <i class="bi bi-bar-chart-line-fill"></i>

                   ENGAGEMENT VENTE

               </a>
           </li>
        </ul>

    </nav>