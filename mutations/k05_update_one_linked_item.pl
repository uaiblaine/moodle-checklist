my $old = <<'OLD';
if (!checklist_item::is_tracked_course($item->linkcourseid)) {
            return; // Not linked
OLD
chop $old;
my $new = <<'NEW';
if (!$item->linkcourseid) {
            return; // Not linked
NEW
chop $new;
s/\Q$old\E/$new/ or die "K05 did not match";
