my $old = <<'OLD';
return $this->checklist->autoupdate != CHECKLIST_AUTOUPDATE_YES || !$item->is_auto_item();
OLD
chop $old;
my $new = <<'NEW';
return true;
NEW
chop $new;
s/\Q$old\E/$new/ or die "W04 did not match";
