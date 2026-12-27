my $old = <<'OLD';
'completionpercent' . $suffix, 'completionpercentenabled' . $suffix, 'notchecked'
OLD
chop $old;
my $new = <<'NEW';
'completionpercent' . $suffix, 'completionpercentenabled', 'notchecked'
NEW
chop $new;
s/\Q$old\E/$new/ or die "F04 did not match";
