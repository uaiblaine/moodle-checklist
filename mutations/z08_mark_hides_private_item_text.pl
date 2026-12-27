my $old = <<'OLD';
'item' => $check->itemuserid ? '' : $check->displaytext,
OLD
chop $old;
my $new = <<'NEW';
'item' => $check->displaytext,
NEW
chop $new;
s/\Q$old\E/$new/ or die "Z08 did not match";
