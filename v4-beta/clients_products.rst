Clients, produits et TVA
========================

Clients
-------

La page **Clients** contient les informations utilisées dans les devis,
factures et factures électroniques :

* société, prénom et nom ;
* informations légales ;
* SIREN ou identifiant d'entreprise ;
* numéro de TVA intracommunautaire ;
* téléphone et e-mail ;
* adresse, code postal, ville et code pays.

Utilisez un code pays ISO 3166-1 alpha-2, par exemple ``FR``, ``BE`` ou ``DE``.
Pour modifier une valeur, cliquez dans la cellule, saisissez le nouveau contenu
et validez avec **Entrée**.

.. video:: _static/videos/client.webm
   :width: 800

Produits et services
--------------------

Chaque entrée du catalogue possède une référence, une désignation, un prix
unitaire hors taxes, un taux de TVA, une catégorie de TVA et l'indication
éventuelle qu'il s'agit d'un en-tête.

Un produit marqué comme **En-tête** devient une ligne descriptive dans le
devis. Il ne participe pas au calcul comme une ligne commerciale classique.

.. video:: _static/videos/produit.webm
   :width: 800

.. _france-deux-taux-tva:

France · Facturer une offre à deux taux de TVA
----------------------------------------------

Dans le profil **France (Factur-X)**, chaque ligne porte un seul taux de TVA.
Si votre produit ou forfait comprend deux éléments distincts qui relèvent de
taux différents, répartissez son prix hors taxes (HT) entre ces éléments.

#. Dans **Produits**, créez deux fiches pour le même produit. Donnez à chacune
   une désignation qui précise l'élément facturé.
#. Sur chaque fiche, saisissez comme **prix unitaire HT** la part du prix
   correspondant à cet élément et renseignez son **taux de TVA**. La somme
   des deux prix unitaires HT doit correspondre au prix HT d'un produit complet.
#. Dans le **devis**, ajoutez les deux fiches sur deux lignes. Pour un produit
   vendu, mettez une quantité de **1** sur chacune. Vérifiez le total HT et
   les montants de TVA avant de créer la facture.

**Exemple pour une offre à 100,00 € HT**, dont 60,00 € relèvent du taux
de 20 % et 40,00 € du taux de 5,5 %.

.. list-table::
   :header-rows: 1

   * - Ligne du devis
     - Montant HT
     - Taux
     - TVA
     - Montant TTC
   * - Offre · élément A
     - 60,00 €
     - 20 %
     - 12,00 €
     - 72,00 €
   * - Offre · élément B
     - 40,00 €
     - 5,5 %
     - 2,20 €
     - 42,20 €
   * - **Total**
     - **100,00 €**
     - —
     - **14,20 €**
     - **114,20 €**

La répartition dépend des éléments réellement vendus. Pour distinguer une offre
composée de plusieurs opérations d'une opération unique, consultez le
`BOFiP sur les offres composites, notamment les paragraphes 10 et 130 à 160
<https://bofip.impots.gouv.fr/bofip/13877-PGP.html>`_.

Catégories de TVA
-----------------

``S``
   Opération soumise à la TVA, notamment aux taux français usuels.

``E``
   Opération exonérée. Un motif d'exonération doit être associé.

``Z``
   Opération taxable au taux zéro.

``O``
   Opération hors champ de la TVA.

``AE``
   Autoliquidation.

``G``
   Exportation hors Union européenne.

``K``
   Livraison intracommunautaire.

La catégorie doit correspondre à la situation fiscale réelle de l'opération.
Le taux numérique et la catégorie sont tous deux exportés dans Factur-X.

Motif d'exonération pour la catégorie E
----------------------------------------

Lorsque vous sélectionnez ``E``, Gestion ouvre automatiquement la fenêtre du
motif d'exonération. Le bouton d'action de la ligne permet de rouvrir la même
fenêtre.

Pour un produit à 0 % nouvellement créé, le motif proposé par défaut est :

``TVA non applicable, art. 293 B du CGI``
   Code Factur-X ``VATEX-FR-FRANCHISE``.

Ce cas est fréquent pour les micro-entrepreneurs bénéficiant de la franchise en
base. Si une autre exonération s'applique, choisissez l'article correspondant
dans la liste. En cas de doute, consultez votre expert-comptable ou
l'administration fiscale.

.. important::

   Une facture Factur-X ne peut actuellement contenir qu'un seul motif
   d'exonération pour l'ensemble de ses lignes de catégorie ``E``. Harmonisez
   les motifs avant de générer le document.

Importer depuis les contacts Nextcloud
---------------------------------------

Le bouton **Import from Contacts** ouvre une recherche dans les carnets auxquels
l'utilisateur connecté a accès. Sélectionnez un contact puis confirmez : son
identité, son entreprise, son premier e-mail, son téléphone et son adresse sont
copiés vers un nouveau client de l'entreprise courante. Le serveur retrouve le
contact dans vos carnets avant l'import et refuse les doublons de même e-mail ou
de même nom/prénom/entreprise. Il s'agit d'une copie ponctuelle, sans
synchronisation ultérieure. Si aucun carnet n'est disponible, Gestion affiche
un message sans modifier les clients.
