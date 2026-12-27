my $old = <<'OLD';
$canuseitem = $checklistitem && $checklistitem->is_shown($groupings);
OLD
chop $old;
my $new = <<'NEW';
$canuseitem = (bool)$checklistitem;
NEW
chop $new;
s/\Q$old\E/$new/ or die "X04 did not match";
