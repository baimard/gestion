Devis, factures, PDF et e-mails
===============================

Devis
-----

La liste des devis permet de créer, ouvrir, dupliquer ou supprimer un devis.
Les colonnes principales sont la date d'émission, le numéro, le client associé,
la version et le statut.

Dans le détail du devis, utilisez **Ajouter produit** pour créer une ligne.
Sélectionnez ensuite le produit, adaptez la quantité et ajoutez un commentaire
si nécessaire. Les flèches permettent de réordonner les lignes.

.. video:: _static/videos/devis.webm
   :width: 800

Taxes personnalisées
--------------------

Dans **Mon entreprise → Paramètres de la société → Facturation**, le
propriétaire d’une entreprise des profils Global ou Canada — Québec peut
enregistrer une taxe avec son nom et son taux en pourcentage (jusqu’à six
décimales). Le catalogue appartient à cette entreprise.

Dans la liste des **Produits** ou sur un **Devis**, le bouton **Taxes
personnalisées** permet de cocher plusieurs taxes. Celles du devis
s’appliquent à toutes ses lignes de produits. Si une taxe est cochée à la fois
sur un produit et sur le devis, elle est comptée une seule fois sur cette
ligne. Les taxes personnalisées s’ajoutent aux taxes ordinaires choisies.
Par exemple, pour utiliser la TPS avec une taxe provinciale personnalisée
au Canada, sélectionner la TPS seule, puis cocher la taxe provinciale.

Chaque taxe est calculée séparément sur le montant de la ligne après remise,
arrondie au centime puis cumulée sous son nom et son taux dans le récapitulatif
du PDF. Un changement de nom ou de taux actualise les brouillons. Une facture
verrouillée et son devis lié conservent les noms, taux et montants lors de la
finalisation. Une taxe utilisée par un produit ou un devis doit être désélectionnée
avant de pouvoir être supprimée du catalogue.

Factures
--------

À la conversion d’un devis, la date d’émission de la facture est celle du
jour. La date de réalisation reprend par défaut la date du devis.

Dans la liste **Factures**, cliquez sur la **Date de réalisation** du
brouillon pour choisir la date réelle de livraison ou de fin de prestation.
La modification est enregistrée automatiquement. Elle conserve la date du
devis, la date d’émission de la facture et l’échéance de paiement.

La facture et son PDF affichent les trois dates séparément au format
AAAA-MM-JJ. Pour les anciens brouillons, Gestion conserve la date d’émission
utilisée jusque-là pour les exports.

Le profil **Canada — Québec** propose le dépôt direct, le virement Interac, le
chèque, les espèces et la carte. Dans **Mon entreprise**, les deux champs
d’inscription correspondent respectivement à la TPS et à la TVQ. Chaque numéro
renseigné apparaît avec son libellé dans les coordonnées de l’émetteur et son
pied de page, à l’écran et dans le PDF.

Le profil **France** propose le virement SEPA, le chèque, les espèces et la
carte. Les brouillons utilisent le code du virement SEPA dans Factur-X. Les
factures déjà finalisées conservent leur code d’origine dans les exports.

.. video:: _static/videos/facture.webm
   :width: 800

Coordonnées sur les documents
--------------------------------

À partir de la version 3.4.2, les coordonnées sont regroupées dans un tableau
**Émetteur / Destinataire**, commun aux devis et aux factures, à l'écran et dans
les PDF. Le logo est redimensionné dans le bloc de l'entreprise pour préserver
la lecture des coordonnées. Les adresses conservent leurs retours à la ligne
et les champs vides n'ajoutent pas de lignes blanches.
Sur mobile, les deux blocs s'affichent l'un sous l'autre.

Générer un PDF
--------------

Depuis un devis ou une facture :

#. vérifiez le dossier de sauvegarde dans les paramètres de **Mon entreprise** ;
#. ouvrez le document ;
#. contrôlez les lignes, les totaux, les coordonnées et les mentions ;
#. cliquez sur **Enregistrer dans Nextcloud (PDF)**.

Le PDF est téléchargé par le navigateur et enregistré dans Nextcloud.

.. video:: _static/videos/pdf.webm
   :width: 800

Envoyer par e-mail
------------------

L'action **Send by email** des listes de devis et de factures utilise le compte
personnel par défaut de l'application **Nextcloud Mail**. Mail doit être installé,
activé et connecté à un compte capable d'envoyer des messages. Si ces prérequis
ne sont pas remplis, Gestion affiche une information sans lancer d'envoi.

La confirmation affiche l'expéditeur et le destinataire en lecture seule ;
le destinataire vient de la fiche client. Le sujet et le message restent
modifiables. Le PDF du document est joint à l'envoi. Un avertissement explique
le verrouillage définitif d'une facture et de son devis avant tentative de
livraison ; un envoi de devis seul ne le verrouille pas. Fermer le dialogue
ou utiliser **Cancel** ne lance ni envoi ni verrouillage. Voir
:doc:`document_lifecycle` pour la conduite à tenir en cas d'échec.

L'ancien point d'entrée d'envoi par le serveur SMTP global reste présent pour
les intégrations existantes. Il exige aussi la référence du document à
finaliser ; il ne remplace pas les prérequis Mail de l'action des listes.

Conservation
------------

Les brouillons affichés dans Gestion reposent sur les données courantes.
Finalisez les documents prêts à être émis comme expliqué dans
:doc:`document_lifecycle`. Après émission ou acceptation, enregistrez une version PDF non modifiable dans
Nextcloud Files et appliquez les durées de conservation exigées dans votre
juridiction.

Remises commerciales
----------------------

Dans un devis modifiable, la colonne **Discount (%)** définit une remise par
ligne, comprise entre 0 et 100 %. Elle s'applique avant la TVA. Le montant HT de
chaque ligne est arrondi au centime, puis les bases sont regroupées par taux de
TVA. Les totaux web, PDF, statistiques et Factur-X utilisent la remise. Les
lignes d'en-tête restent descriptives et ne participent pas aux totaux.

Dans le XML Factur-X, le prix net de la ligne intègre la remise et correspond à
son montant HT. Cette version ne propose pas de remise globale sur le document.

Verrouillage des documents
---------------------------

Le bouton **Finalize and lock**, réservé à la facture, demande une confirmation
puis verrouille la facture et son devis. Le devis reste modifiable tant qu'aucune
facture liée n'est finalisée. Le cadenas de la liste des devis permet d'ouvrir
le document et reflète cet état ; un message rouge indique le verrouillage lié
à une facture.

Les envois d'une facture par e-mail la verrouillent avant la tentative
de livraison. Un échec ne lève pas cette protection. Les envois d'un devis ne le
verrouillent pas. Le téléchargement des PDF reste disponible dans tous les cas.

Le verrouillage protège le contenu des documents, leur suppression ainsi que
les fiches client et produits liées. La facture conserve les informations de l'émetteur. Dans les
listes **Devis** et **Factures**, cliquez sur la cellule **État** pour mettre
à jour le suivi, par exemple **Accepté** ou **Payé**, même après la
finalisation. Le statut figure dans l'historique des modifications. La date
d'échéance et le moyen de paiement de la facture restent verrouillés.

Pour une nouvelle offre, dupliquez le devis ou le produit. Les brouillons reprennent les
changements apportés à la fiche de l'émetteur dans **Mon entreprise**.

Même sans verrouillage, les produits utilisés par un devis, les clients utilisés
par un devis et les devis liés à une facture ne peuvent pas être supprimés.
La suppression d'un devis brouillon supprime ses lignes pour éviter les
références orphelines. Une entreprise contenant un document verrouillé ne peut
pas être supprimée.


Pour le détail des messages, des confirmations avant envoi, des états
brouillon/verrouillé et des solutions après un refus, consultez
:doc:`document_lifecycle`.
