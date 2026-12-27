my $old = <<'OLD';
$event->update($eventdata, false);
OLD
chop $old;
my $new = <<'NEW';
$event->update($eventdata);
NEW
chop $new;
s/\Q$old\E/$new/ or die "E05 did not match";
