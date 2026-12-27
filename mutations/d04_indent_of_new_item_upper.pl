my $old = <<'OLD';
$item->indent = max(0, min((int)$indent, CHECKLIST_MAX_INDENT));
OLD
chop $old;
my $new = <<'NEW';
$item->indent = max(0, (int)$indent);
NEW
chop $new;
s/\Q$old\E/$new/ or die "D04 did not match";
