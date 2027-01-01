Statistiques, sauvegardes et informations
=========================================

Statistiques
------------

La page **Statistiques** affiche un tableau à la fois. Changez d’onglet
sans perdre le mois sélectionné ni les résultats déjà chargés.

L’onglet **Chiffre d’affaires** présente le chiffre d’affaires mensuel hors
taxes et le total annuel, par mois d’échéance des factures.

Dans l’onglet **Taxes collectées**, sélectionnez un mois d’émission pour
consulter les factures finalisées de l'entreprise. Le mois le plus récent
apparaît en premier. Pour une ancienne facture sans date d'émission, Gestion
reprend la date de prestation indiquée sur le document.

Chaque profil de facturation et chaque devise ont leur propre total.
Le détail indique la base HT après remise et le montant par taxe et par taux.
Le profil **France** présente la TVA, **Canada — Québec** distingue la TPS
et la TVQ, et les taxes personnalisées apparaissent sous leur nom pour les
profils **Global** et **Canada — Québec**. Plusieurs taxes peuvent porter
sur la même base HT.

Par exemple, une facture de 100 € HT après remise au taux de 20 % ajoute
20 € de TVA au mois d'émission. Pour préparer une déclaration, vérifiez
le mois d'exigibilité selon votre régime. Le cadre ne tient compte ni des
dates d'encaissement effectives ni des taxes déductibles sur les achats.

Factures électroniques et écarts
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

L’onglet **Factures électroniques** est réservé au propriétaire d’une
entreprise France connectée à Qonto. Choisissez un **Mois d’émission**,
puis cliquez sur **Comparer les factures**. Gestion lit
les pages de factures de Qonto à la demande. Les montants sont TTC, par
devise, indépendamment du règlement. Le tableau ne modifie aucun document.

* **Dépenses** compare les factures reçues sur le réseau aux autres factures
  fournisseurs de Qonto. Gestion ne possède pas de registre d’achats local.
  Les avoirs sont déduits. Les pièces non financières, les justificatifs
  identifiés comme tels et les factures rejetées ou écartées sont exclus.
  Une facture reçue par un seul canal peut donc expliquer un écart normal.
* **Ventes** compare les transmissions confirmées, hors annulations et rejets,
  à toutes les factures France finalisées dans Gestion. Une facture simplement
  importée ou acceptée pour traitement reste à vérifier. Le montant local sans
  correspondance électronique apparaît sous le total des ventes concernées.

L’écart est égal au montant électronique moins le montant de référence.
Par exemple, pour 120 € transmis et 150 € finalisés dans Gestion, l’écart
est de −30 €. Les deux colonnes peuvent contenir la même facture et ne
doivent pas être additionnées.

Ouvrez **À vérifier** pour repérer les écarts, même lorsque leur somme est
nulle. Décochez **Afficher uniquement les écarts** pour voir aussi les
correspondances. Pour les ventes, Gestion vérifie en priorité l’identifiant
Qonto enregistré, puis le numéro de facture s’il est unique et sans lien
existant. Pour les dépenses, le fournisseur et le type de pièce doivent
aussi correspondre. Les doublons possibles sont signalés. Les factures sans
date d’émission exploitable ne sont affectées à aucun mois. Les montants,
devises ou sources manquants sont signalés et exclus du calcul.

Sauvegarde et restauration
---------------------------

Dans **Mon entreprise**, la carte **Backups and recovery** permet de télécharger
une sauvegarde JSON. Une copie est également enregistrée dans
``.gestion/backup/`` dans vos fichiers Nextcloud. Seules les entreprises dont
vous êtes propriétaire sont exportées, avec leurs clients, produits, devis,
factures et lignes de produits. Les fichiers PDF, logos, partages, identifiants
des plateformes électroniques et anciens journaux ne sont pas inclus.

Pour restaurer, sélectionnez un fichier JSON Gestion (20 Mo maximum), vérifiez
l'aperçu, puis confirmez. La restauration crée de **nouvelles entreprises** dont
vous devenez propriétaire. Elle ne remplace ni ne supprime les données en place.
Tous les identifiants et liens entre les enregistrements sont réattribués dans
une transaction ; en cas d'échec, aucun import partiel n'est conservé. Les états
de verrouillage des factures et la protection de leurs devis sont conservés.
Les plateformes doivent être reconfigurées. Pour une facture France déjà
verrouillée au moment de la sauvegarde, Gestion conserve le marqueur de suivi
Qonto lorsqu'il est disponible. Après restauration, utilisez l’actualisation
du statut. Si l’archive ne contient aucun marqueur, vérifiez directement la
facture dans Qonto. Gestion bloque son réimport depuis la copie restaurée.

Les anciens fichiers texte séparés par des points-virgules ne peuvent pas être
restaurés automatiquement : ils ne conservent pas de façon fiable les colonnes,
les séparateurs présents dans les champs et les retours à la ligne.

Historique des modifications
-----------------------------

Dans **Mon entreprise** ou dans le détail d'un document, ouvrez **Change
history**. Les événements sont limités à l'entreprise courante, avec l'auteur,
la date UTC et les anciennes et nouvelles valeurs des champs édités. Les
événements de création, suppression, verrouillage, réorganisation et restauration
sont aussi enregistrés. Le bouton de chargement donne accès aux événements plus
anciens, par lots de 200. Le suivi commence à la mise à jour ; il ne reconstitue
pas les modifications antérieures. Les secrets des plateformes ne sont pas
journalisés. Ce journal applicatif n'est pas un archivage légal certifié.

Réglage des décimales
----------------------

Dans **Mon entreprise**, la carte **Number formatting** règle de 0 à 6 décimales
l'affichage des prix unitaires et des quantités. Les valeurs stockées ne sont pas
tronquées : une édition affiche la valeur d'origine. Les totaux monétaires
restent arrondis au centime et les calculs fiscaux ne dépendent pas du réglage
d'affichage.

Notice légale
-------------

La page **Notice légale** rassemble des informations par pays. La section
française fournit des rappels généraux sur la facturation et les obligations
des micro-entrepreneurs. Vérifiez toujours la date de mise à jour et les textes
officiels applicables.

À propos et version
-------------------

Le bouton **À propos** affiche les nouveautés et les liens du projet. La version
installée apparaît aussi au bas de la navigation. Ces deux valeurs proviennent
automatiquement de ``appinfo/info.xml``.

La fermeture de la fenêtre des nouveautés est mémorisée individuellement,
y compris pour les utilisateurs d’une entreprise partagée.
