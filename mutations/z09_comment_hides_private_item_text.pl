my $old = <<'OLD';
'item' => $comment->itemuserid ? '' : $comment->displaytext,
OLD
chop $old;
my $new = <<'NEW';
'item' => $comment->displaytext,
NEW
chop $new;
s/\Q$old\E/$new/ or die "Z09 did not match";
